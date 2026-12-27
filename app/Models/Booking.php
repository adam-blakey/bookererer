<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One revision of a booking. Each status change adds a row with the same booking_ID, so never call
 * save(), update() or delete() on a loaded model: they would change every revision.
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $primaryKey = 'booking_ID';

    public $incrementing = false;

    public $timestamps = false;

    protected $dateFormat = 'U';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'booking_ID' => 'integer',
            'booking_ensemble' => 'integer',
            'status' => BookingStatus::class,
            'datetime' => 'datetime',
            'datetime_end' => 'datetime',
            'updated_datetime' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function ensemble(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booking_ensemble', 'ID')->withDefault(['name' => 'Unknown ensemble']);
    }

    /**
     * Only the latest revision of each booking.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('deleted', 0)->where('status', fn ($latest) => $latest
            ->from('bookings as revisions')
            ->selectRaw('max(revisions.status)')
            ->whereColumn('revisions.booking_ID', 'bookings.booking_ID')
            ->where('revisions.deleted', 0));
    }

    /**
     * Other bookings that share a day with the given range.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeClashingWith(Builder $query, Carbon $start, Carbon $end, ?int $exceptId): void
    {
        $query->current()
            ->where('status', '!=', BookingStatus::Cancelled)
            ->where('datetime', '<=', $end->copy()->endOfDay()->timestamp)
            ->where('datetime_end', '>=', $start->copy()->startOfDay()->timestamp)
            ->when($exceptId, fn ($query) => $query->where('booking_ID', '!=', $exceptId))
            ->orderBy('booking_ID');
    }

    public function resolveRouteBinding($value, $field = null): self
    {
        return self::current()->where('booking_ID', $value)->firstOrFail();
    }

    public function dateRange(): string
    {
        [$start, $end] = [$this->datetime, $this->datetime_end];

        return $start->format('l, jS F Y').' at '.$start->format('H:i').match (true) {
            $start->eq($end) => '',
            $start->isSameDay($end) => ' — '.$end->format('H:i'),
            default => ' — '.$end->format('l, jS F Y').' at '.$end->format('H:i'),
        };
    }

    /** @return array<string, string> */
    public function calendarLinks(): array
    {
        $start = $this->datetime->utc();
        $end = $this->datetime_end->utc();
        $compact = 'Ymd\THis\Z';
        $details = 'Generated automatically by '.config('app.name').'.';
        $escape = fn (string $text) => addcslashes(str_replace(["\r", "\n"], ' ', $text), ',;\\');

        $outlook = http_build_query([
            'path' => '/calendar/action/compose', 'rru' => 'addevent', 'subject' => $this->name, 'location' => $this->location,
            'body' => $details, 'startdt' => $start->toIso8601String(), 'enddt' => $end->toIso8601String(),
        ], encoding_type: PHP_QUERY_RFC3986);

        return [
            'Google' => 'https://calendar.google.com/calendar/render?'.http_build_query([
                'action' => 'TEMPLATE', 'text' => $this->name, 'location' => $this->location, 'details' => $details,
                'dates' => $start->format($compact).'/'.$end->format($compact),
            ]),
            'Outlook' => "https://outlook.live.com/calendar/0/deeplink/compose?{$outlook}",
            'Office 365' => "https://outlook.office.com/calendar/0/deeplink/compose?{$outlook}",
            'Yahoo' => 'https://calendar.yahoo.com/?'.http_build_query([
                'v' => 60, 'title' => $this->name, 'in_loc' => $this->location, 'desc' => $details,
                'st' => $start->format($compact), 'et' => $end->format($compact),
            ]),
            'ICS' => 'data:text/calendar;charset=utf-8,'.rawurlencode(implode("\r\n", [
                'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Bookererer//EN', 'BEGIN:VEVENT',
                "UID:booking-{$this->booking_ID}@".parse_url(config('app.url'), PHP_URL_HOST),
                'DTSTAMP:'.$this->updated_datetime->utc()->format($compact),
                'DTSTART:'.$start->format($compact), 'DTEND:'.$end->format($compact),
                'SUMMARY:'.$escape($this->name), 'LOCATION:'.$escape($this->location), 'DESCRIPTION:'.$details,
                'END:VEVENT', 'END:VCALENDAR', '',
            ])),
        ];
    }
}
