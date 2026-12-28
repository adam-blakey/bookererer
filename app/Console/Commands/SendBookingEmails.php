<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Mail\BookingUpdated;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('bookings:send-emails')]
#[Description('Email the ensemble and Keiron about booking changes not yet emailed')]
class SendBookingEmails extends Command implements Isolatable
{
    public function handle(): int
    {
        $keiron = User::where('user_level', User::KEIRON)->first()?->emails() ?? [];
        $result = self::SUCCESS;

        foreach (Booking::where('emails_sent', 0)->with('ensemble')->get() as $booking) {
            $ensemble = $booking->ensemble->emails();

            // Addressed to whoever acts next, with the other party copied in.
            [$to, $cc] = in_array($booking->status, [BookingStatus::Draft, BookingStatus::Accepted], true)
                ? [$ensemble, $keiron]
                : [$keiron, $ensemble];

            try {
                Mail::to($to)->cc(array_diff($cc, $to))->send(new BookingUpdated($booking));
            } catch (Throwable $e) {
                // Left unsent, so the next run tries again.
                report($e);
                $result = self::FAILURE;

                continue;
            }

            Booking::where('booking_ID', $booking->booking_ID)->where('status', $booking->status)->update(['emails_sent' => 1]);
        }

        return $result;
    }
}
