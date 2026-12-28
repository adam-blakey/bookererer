<?php

namespace App\Providers;

use App\Enums\BookingStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Laravel only binds string-backed enums by itself; the routes limit {bookingStatus} to 0-5.
        Route::bind('bookingStatus', fn (string $status) => BookingStatus::from((int) $status));

        ResetPassword::createUrlUsing(fn (User $user, string $token) => route('password.reset', [
            'token' => $token,
            'username' => $user->username,
        ]));
    }
}
