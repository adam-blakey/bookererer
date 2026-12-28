@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
  <form method="post" action="{{ route('password.email') }}" class="card card-md">
    @csrf
    <div class="card-body">
      <h2 class="card-title text-center mb-4">Forgot password</h2>
      <p class="text-muted">Enter your username and we will email you a link to set a new password.</p>
      @include('layouts.field', ['name' => 'username', 'label' => 'Username', 'autocomplete' => 'username'])
      <button class="btn btn-primary w-100">Email me a link</button>
    </div>
  </form>
  <p class="text-center mt-3"><a href="{{ route('login') }}">Back to login</a></p>
@endsection
