<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\SettingsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
        Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');

    Route::middleware('can:manage-settings')->group(function () {
        Route::view('/settings', 'settings')->name('settings');
        Route::post('/settings/test-email', [SettingsController::class, 'sendTestEmail'])->middleware('throttle:10,1')->name('settings.test-email');
    });

    Route::where(['booking' => '[0-9]{1,18}', 'id' => '[0-9]{1,18}', 'bookingStatus' => '[0-5]'])->group(function () {
        Route::get('/bookings/{booking}/{bookingStatus}', [BookingController::class, 'edit'])->name('bookings.edit');
        Route::post('/bookings/{booking}/{bookingStatus}', [BookingController::class, 'update'])->name('bookings.update');
        Route::get('/bookings/{id}/{bookingStatus}/email', [BookingController::class, 'email'])->name('bookings.email');
    });
});

// Addresses of the old app, which are linked from emails it sent.
Route::redirect('/book.php', '/');
Route::redirect('/login.php', '/login');
Route::get('/view-email.php', fn (Request $request) => to_route('bookings.email', [$request->integer('id'), $request->integer('status')]));
