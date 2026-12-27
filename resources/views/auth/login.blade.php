@extends('layouts.app')

@section('title', 'Login')

@section('content')
  <form method="post" action="{{ route('login') }}" class="card card-md">
    @csrf
    <div class="card-body">
      <h2 class="card-title text-center mb-4">Login to your account</h2>
      @include('layouts.field', ['name' => 'username', 'label' => 'Username', 'autocomplete' => 'username'])
      @include('layouts.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password'])
      <a href="{{ route('password.request') }}">I forgot password</a>
      <div class="form-footer">
        <button class="btn btn-primary w-100">Log in</button>
      </div>
      <p class="text-muted mt-4 mb-0">By logging in, you allow us to store a cookie in your browser that keeps you logged in.</p>
    </div>
  </form>
@endsection
