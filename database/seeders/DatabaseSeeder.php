<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo logins for local development; every password is "password".
     */
    public function run(): void
    {
        User::factory()->administrator()->create(['username' => 'admin']);
        User::factory()->keiron()->create(['username' => 'keiron']);
        $ensemble = User::factory()->create(['username' => 'ensemble']);

        foreach (BookingStatus::cases() as $status) {
            Booking::factory()->create(['status' => $status, 'booking_ensemble' => $ensemble->ID]);
        }
    }
}
