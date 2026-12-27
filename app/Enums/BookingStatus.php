<?php

namespace App\Enums;

enum BookingStatus: int
{
    case Draft = 0;
    case Submitted = 1;
    case Rejected = 2;
    case Accepted = 3;
    case Confirmed = 4;
    case Cancelled = 5;

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::Accepted, self::Rejected],
            self::Accepted => [self::Confirmed],
            self::Confirmed => [self::Cancelled],
            self::Rejected, self::Cancelled => [],
        };
    }

    /**
     * The form fields that may change when a booking moves to this status.
     *
     * @return list<string>
     */
    public function editable(): array
    {
        return match ($this) {
            self::Draft, self::Submitted => ['name', 'ensemble', 'date', 'time', 'date_end', 'time_end', 'location'],
            self::Confirmed => ['name', 'time', 'time_end', 'location'],
            default => [],
        };
    }

    public function action(): string
    {
        return match ($this) {
            self::Draft => 'Create draft booking',
            self::Submitted => 'Submit to Keiron',
            self::Rejected => 'Decline',
            self::Accepted => 'Accept',
            self::Confirmed => 'Confirm final details',
            self::Cancelled => 'Cancel booking',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Accepted => 'success',
            self::Rejected, self::Cancelled => 'danger',
            default => 'primary',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Draft => 'Ensemble created booking',
            self::Submitted => 'Ensemble submitted booking to Keiron',
            self::Rejected => 'Keiron rejected booking',
            self::Accepted => 'Keiron accepted booking',
            self::Confirmed => 'Ensemble confirmed final details',
            self::Cancelled => 'Ensemble cancelled booking',
        };
    }

    public function waitingFor(): string
    {
        return match ($this) {
            self::Draft, self::Accepted => 'Ensemble',
            self::Submitted => 'Keiron',
            default => '-',
        };
    }

    public function emailHeading(string $ensemble): string
    {
        return match ($this) {
            self::Draft => "ACTION: {$ensemble} to submit booking",
            self::Submitted => 'ACTION: Keiron to accept or reject booking',
            self::Rejected => 'EVENT REJECTED',
            self::Accepted => "ACTION: {$ensemble} to confirm final details",
            self::Confirmed => "FYI: {$ensemble} confirmed final details",
            self::Cancelled => "EVENT CANCELLED BY {$ensemble}",
        };
    }

    /**
     * Badge colours of the ensemble, Keiron, ensemble approval steps; black steps are not reached yet.
     *
     * @return array{string, string, string}
     */
    public function steps(): array
    {
        return match ($this) {
            self::Draft => ['blue', 'black', 'black'],
            self::Submitted => ['green', 'blue', 'black'],
            self::Rejected => ['green', 'red', 'black'],
            self::Accepted => ['green', 'green', 'blue'],
            self::Confirmed => ['green', 'green', 'green'],
            self::Cancelled => ['green', 'green', 'red'],
        };
    }
}
