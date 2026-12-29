@extends('layouts.app')

@section('title', 'Settings')

@section('content')
  <form method="post" action="{{ route('settings.test-email') }}" class="card">
    @csrf
    <div class="card-header">
      <h3 class="card-title">Send a test email</h3>
    </div>
    <div class="card-body">
      @include('layouts.field', ['name' => 'email', 'label' => 'Send to', 'type' => 'email', 'value' => auth()->user()->emails()[0] ?? '', 'autocomplete' => 'email'])
    </div>
    <div class="card-footer d-flex">
      <a href="{{ route('bookings.index') }}" class="btn btn-link">Back</a>
      <button class="btn btn-primary ms-auto">Send test email</button>
    </div>
  </form>
@endsection
