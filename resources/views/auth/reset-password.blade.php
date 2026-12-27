@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
  <form method="post" action="{{ route('password.update') }}" class="card card-md">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="card-body">
      <h2 class="card-title text-center mb-4">Reset password</h2>
      @include('layouts.field', ['name' => 'username', 'label' => 'Username', 'value' => $username, 'autocomplete' => 'username'])
      @include('layouts.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'autocomplete' => 'new-password'])
      @include('layouts.field', ['name' => 'password_confirmation', 'label' => 'Confirm new password', 'type' => 'password', 'autocomplete' => 'new-password'])
      <button class="btn btn-primary w-100">Reset password</button>
    </div>
  </form>
@endsection
