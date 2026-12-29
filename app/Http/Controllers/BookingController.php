<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Mail\BookingUpdated;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController
{
    private const SORTS = [
        'datetime' => 'Date',
        'booking_ensemble' => 'Ensemble',
        'name' => 'Name',
        'location' => 'Location',
        'status' => 'Status',
    ];

    public function index(Request $request): View
    {
        $sort = in_array($request->query('sort'), array_keys(self::SORTS), true) ? $request->query('sort') : 'datetime';
        $order = $request->query('order') === 'ASC' ? 'ASC' : 'DESC';
        $hidePast = $request->boolean('hide_past', true);

        return view('bookings.index', [
            'bookings' => Booking::current()
                ->select('bookings.*')
                ->selectSub(fn ($query) => $query
                    ->from('bookings as revisions')
                    ->selectRaw('min(revisions.updated_datetime)')
                    ->whereColumn('revisions.booking_ID', 'bookings.booking_ID')
                    ->where('revisions.deleted', 0), 'first_created')
                ->withCasts(['first_created' => 'datetime'])
                ->with('ensemble')
                ->when($hidePast, fn ($query) => $query->where('datetime_end', '>=', today()->timestamp))
                ->orderBy($sort, strtolower($order))
                // Keeps the order of equal rows the same from page to page.
                ->orderBy('booking_ID')
                ->paginate(25)
                ->withQueryString(),
            'sorts' => self::SORTS,
            'sort' => $sort,
            'order' => $order,
            'hidePast' => $hidePast,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Booking::class);

        return $this->form($request->user(), null, BookingStatus::Draft);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Booking::class);

        return $this->save($request, null, BookingStatus::Draft);
    }

    public function edit(Request $request, Booking $booking, BookingStatus $status): View|RedirectResponse
    {
        if ($booking->status->value >= $status->value) {
            return $this->alreadyUpdated();
        }

        Gate::authorize('move', [$booking, $status]);

        return $this->form($request->user(), $booking, $status);
    }

    public function update(Request $request, Booking $booking, BookingStatus $status): RedirectResponse
    {
        // A double-click, or someone else who got there first: statuses only go up.
        if ($booking->status->value >= $status->value) {
            return $this->alreadyUpdated();
        }

        Gate::authorize('move', [$booking, $status]);

        return $this->save($request, $booking, $status);
    }

    public function email(int $id, BookingStatus $status): BookingUpdated
    {
        return new BookingUpdated(Booking::where('booking_ID', $id)->where('status', $status)->firstOrFail());
    }

    private function form(User $user, ?Booking $booking, BookingStatus $status): View
    {
        return view('bookings.form', [
            'booking' => $booking,
            'status' => $status,
            'ensembles' => $user->bookableEnsembles()->get(),
        ]);
    }

    private function save(Request $request, ?Booking $booking, BookingStatus $status): RedirectResponse
    {
        $user = $request->user();
        $editable = $status->editable();

        // The old app's date columns may be 32-bit, which end in January 2038.
        $date = ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2038-01-01'];

        $data = $request->validate(Arr::only([
            'name' => ['required', 'string', 'max:255'],
            'ensemble' => ['required', Rule::in($user->bookableEnsembles()->pluck('ID'))],
            'date' => $date,
            'time' => ['required', 'date_format:H:i'],
            'date_end' => $date,
            'time_end' => ['required', 'date_format:H:i'],
            'location' => ['required', 'string', 'max:255'],
        ], $editable));

        $start = $booking?->datetime;
        $end = $booking?->datetime_end;

        if ($editable) {
            $start = Carbon::parse(($data['date'] ?? $start->toDateString()).' '.$data['time']);
            $end = Carbon::parse(($data['date_end'] ?? $end->toDateString()).' '.$data['time_end']);

            if ($end->lt($start)) {
                throw ValidationException::withMessages(['time_end' => 'The event must end after it starts.']);
            }
        }

        $ensemble = (int) ($data['ensemble'] ?? $booking->booking_ensemble);

        // Keiron does not need to approve his own bookings.
        if (in_array('ensemble', $editable) && $user->user_level === User::KEIRON && $ensemble === $user->ID) {
            $status = BookingStatus::Confirmed;
        }

        // The lock stops two requests from taking the same booking_ID or making the same status change.
        return Cache::lock('save-booking', 10)->block(5, function () use ($request, $booking, $status, $user, $data, $editable, $start, $end, $ensemble) {
            if ($booking && Booking::current()->where('booking_ID', $booking->booking_ID)->value('status') !== $booking->status) {
                return $this->alreadyUpdated();
            }

            if (in_array('date', $editable)) {
                $clashes = Booking::clashingWith($start, $end, $booking?->booking_ID)->with('ensemble')->get();

                if ($clashes->whereNotIn('booking_ID', (array) $request->input('clash_agreed'))->isNotEmpty()) {
                    return back()->withInput()->with('clashes', $clashes->mapWithKeys(fn (Booking $clash) => [
                        $clash->booking_ID => "{$clash->name}, by {$clash->ensemble->name}: {$clash->dateRange()}",
                    ])->all());
                }
            }

            Booking::create([
                'booking_ID' => $booking->booking_ID ?? Booking::max('booking_ID') + 1,
                'name' => $data['name'] ?? $booking->name,
                'status' => $status,
                'booking_ensemble' => $ensemble,
                'datetime' => $start,
                'datetime_end' => $end,
                'location' => $data['location'] ?? $booking->location,
                'updated_datetime' => now(),
                'updated_by' => $user->ID,
                'deleted' => 0,
                'emails_sent' => 0,
            ]);

            return to_route('bookings.index')->with('success', 'Booking saved.');
        });
    }

    private function alreadyUpdated(): RedirectResponse
    {
        return to_route('bookings.index')->with('error', 'That booking has already been updated. Please check its details below.');
    }
}
