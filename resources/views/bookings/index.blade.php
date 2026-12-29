@extends('layouts.app')

@section('content')
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Book Keiron for events</h3>
      @can('create', App\Models\Booking::class)
        <a href="{{ route('bookings.create') }}" class="btn btn-primary ms-auto">Add booking</a>
      @endcan
    </div>
    <form method="get" class="card-body border-bottom d-flex flex-wrap align-items-center gap-2">
      <select class="form-select w-auto" name="sort" aria-label="Sort by">
        @foreach ($sorts as $value => $text)
          <option value="{{ $value }}" @selected($value === $sort)>{{ $text }}</option>
        @endforeach
      </select>
      <select class="form-select w-auto" name="order" aria-label="Sort direction">
        <option value="DESC">Desc.</option>
        <option value="ASC" @selected($order === 'ASC')>Asc.</option>
      </select>
      <input type="hidden" name="hide_past" value="0">
      <label class="form-check mb-0">
        <input type="checkbox" class="form-check-input" name="hide_past" value="1" @checked($hidePast)>
        <span class="form-check-label">Hide previous dates</span>
      </label>
      <button class="btn btn-warning">Update list</button>
    </form>
    <div class="table-responsive">
      <table class="table card-table table-vcenter text-nowrap">
        <thead>
          <tr>
            <th></th>
            <th>Ensemble</th>
            <th>Name</th>
            <th>Booking date</th>
            <th>Booking location</th>
            <th>First created</th>
            <th>Last updated</th>
            <th>Approval status</th>
            <th>Status code</th>
            <th>Waiting for</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($bookings as $booking)
            @php
              $actions = array_filter($booking->status->next(), fn ($to) => auth()->user()->can('move', [$booking, $to]));
              $greyed = auth()->user()->user_level < App\Models\User::KEIRON && auth()->user()->ID !== $booking->booking_ensemble;
              $logo = $booking->ensemble->logo;
            @endphp
            <tr class="{{ $greyed ? 'opacity-50' : '' }}">
              <td>
                @if ($actions && $booking->status !== App\Enums\BookingStatus::Confirmed)
                  <span class="badge bg-primary" title="Needs your attention"></span>
                @endif
              </td>
              <td><span class="avatar" style="background-image: url('{{ $logo }}')" title="{{ $booking->ensemble->name }}"></span></td>
              <td>{{ $booking->name }}</td>
              <td>
                {{ $booking->dateRange() }}
                <details>
                  <summary class="text-primary">Add to calendar</summary>
                  @foreach ($booking->calendarLinks() as $calendar => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" @if ($calendar === 'ICS') download="booking-{{ $booking->booking_ID }}.ics" @endif>{{ $calendar }}</a>
                  @endforeach
                </details>
              </td>
              <td>
                {{ $booking->location }}
                <div><a href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode($booking->location) }}" target="_blank" rel="noopener">Get directions</a></div>
              </td>
              <td class="text-muted">{{ $booking->first_created->format('Y-m-d H:i') }}</td>
              <td>
                {{ $booking->status->description() }}
                <div class="text-muted">{{ $booking->updated_datetime->diffForHumans() }}</div>
              </td>
              <td>
                @foreach ($booking->status->steps() as $colour)
                  <span class="avatar {{ $colour === 'black' ? 'opacity-20' : '' }}" style="background-image: url('{{ $loop->iteration === 2 ? config('app.owner_photo_url') : $logo }}')"><span class="badge bg-{{ $colour }}">{{ $loop->iteration }}</span></span>
                @endforeach
              </td>
              <td class="text-center"><span class="badge bg-orange badge-pill">{{ $booking->status->value }}</span></td>
              <td class="text-muted">{{ $booking->status->waitingFor() }}</td>
              <td>
                @forelse ($actions as $to)
                  <a href="{{ route('bookings.edit', [$booking, $to]) }}" class="btn btn-{{ $to->colour() }}">{{ $to->action() }}</a>
                @empty
                  <span class="text-muted">-</span>
                @endforelse
              </td>
            </tr>
          @empty
            <tr><td colspan="11" class="text-center text-muted">No bookings to show.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($bookings->hasPages())
      <div class="card-footer">{{ $bookings->links() }}</div>
    @endif
  </div>
@endsection
