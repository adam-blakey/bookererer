@extends('layouts.app')

@section('title', $status->action())

@php($locked = fn (string $field) => ! in_array($field, $status->editable(), true))

@section('content')
  <form method="post" action="{{ $booking ? route('bookings.update', [$booking, $status]) : route('bookings.store') }}" class="card">
    @csrf
    <div class="card-status-top bg-{{ $status->colour() }}"></div>
    <div class="card-header">
      <h3 class="card-title">{{ $status->action() }}</h3>
    </div>
    <div class="card-body">
      @if (session('clashes'))
        <div class="alert alert-warning" role="alert">
          There are existing bookings on the same day:
          <ul>
            @foreach (session('clashes') as $id => $clash)
              <li>{{ $clash }}<input type="hidden" name="clash_agreed[]" value="{{ $id }}"></li>
            @endforeach
          </ul>
          <strong>Please submit again if you intend to ignore this warning.</strong>
        </div>
      @endif

      @if ($status->editable())
        <p>Please feel free to amend any details.</p>
      @endif

      @include('layouts.field', ['name' => 'name', 'label' => 'Booking name', 'value' => $booking?->name, 'disabled' => $locked('name')])

      <div class="mb-3">
        <label class="form-label required" for="ensemble">Ensemble</label>
        <select class="form-select @error('ensemble') is-invalid @enderror" name="ensemble" id="ensemble" required @disabled($locked('ensemble'))>
          @if ($locked('ensemble'))
            <option>{{ $booking->ensemble->name }}</option>
          @else
            @foreach ($ensembles as $ensemble)
              <option value="{{ $ensemble->ID }}" @selected($ensemble->ID === (int) old('ensemble', $booking->booking_ensemble ?? auth()->id()))>{{ $ensemble->name }}</option>
            @endforeach
          @endif
        </select>
        @error('ensemble')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>

      <div class="row">
        <div class="col-lg-6">@include('layouts.field', ['name' => 'date', 'label' => 'Start event date', 'type' => 'date', 'value' => $booking?->datetime->format('Y-m-d'), 'disabled' => $locked('date')])</div>
        <div class="col-lg-6">@include('layouts.field', ['name' => 'time', 'label' => 'Start event time', 'type' => 'time', 'value' => $booking?->datetime->format('H:i'), 'disabled' => $locked('time')])</div>
        <div class="col-lg-6">@include('layouts.field', ['name' => 'date_end', 'label' => 'End event date', 'type' => 'date', 'value' => $booking?->datetime_end->format('Y-m-d'), 'disabled' => $locked('date_end')])</div>
        <div class="col-lg-6">@include('layouts.field', ['name' => 'time_end', 'label' => 'End event time', 'type' => 'time', 'value' => $booking?->datetime_end->format('H:i'), 'disabled' => $locked('time_end')])</div>
      </div>

      @include('layouts.field', ['name' => 'location', 'label' => 'Location', 'value' => $booking?->location, 'disabled' => $locked('location')])
    </div>
    <div class="card-footer d-flex">
      <a href="{{ route('bookings.index') }}" class="btn btn-link">Back</a>
      <button class="btn btn-{{ $status->colour() }} ms-auto">{{ $status->action() }}</button>
    </div>
  </form>
@endsection
