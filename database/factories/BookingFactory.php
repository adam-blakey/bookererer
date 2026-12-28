<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $start = Carbon::parse('+'.fake()->numberBetween(1, 300).' days 19:00');

        return [
            'booking_ID' => fn () => Booking::max('booking_ID') + 1,
            'name' => fake()->words(3, true),
            'status' => BookingStatus::Draft,
            'booking_ensemble' => User::factory(),
            'datetime' => $start,
            'datetime_end' => $start->copy()->addHours(2),
            'location' => fake()->city(),
            'updated_datetime' => now(),
            'updated_by' => fn (array $attributes) => $attributes['booking_ensemble'],
            'deleted' => 0,
            'emails_sent' => 0,
        ];
    }
}
