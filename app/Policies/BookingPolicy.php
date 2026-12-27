<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function create(User $user): bool
    {
        return $user->user_level >= User::ENSEMBLE;
    }

    public function move(User $user, Booking $booking, BookingStatus $to): bool
    {
        if (! in_array($to, $booking->status->next(), true)) {
            return false;
        }

        return $user->user_level === User::ADMINISTRATOR || match ($to) {
            BookingStatus::Accepted, BookingStatus::Rejected => $user->user_level === User::KEIRON,
            default => $user->user_level >= User::ENSEMBLE && $user->ID === $booking->booking_ensemble,
        };
    }
}
