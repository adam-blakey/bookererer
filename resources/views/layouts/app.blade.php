<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#009f79">
  <meta name="robots" content="noindex,nofollow">
  <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
  <link href="{{ asset('css/tabler.min.css') }}" rel="stylesheet">
</head>
<body class="@guest border-top-wide border-primary @endguest">
  <div class="page">
    @auth
      <header class="navbar navbar-light d-print-none">
        <div class="container-xl">
          <a href="{{ route('bookings.index') }}" class="navbar-brand">@include('layouts.logo')</a>
          <div class="d-flex align-items-center">
            @can('manage-settings')<a href="{{ route('settings') }}" title="Settings" class="d-flex align-items-center text-reset">@endcan
            <span class="avatar avatar-sm" style="background-image: url('{{ auth()->user()->logo }}')"></span>
            <div class="px-2">
              <div>{{ auth()->user()->name }}</div>
              <div class="small text-muted">{{ auth()->user()->role() }}</div>
            </div>
            @can('manage-settings')</a>@endcan
            <form method="post" action="{{ route('logout') }}">
              @csrf
              <button class="btn btn-sm">Logout</button>
            </form>
          </div>
        </div>
      </header>
    @endauth

    <div class="page-wrapper">
      <main class="page-body">
        <div class="@auth container-xl @else container-tight py-4 @endauth">
          @guest
            <div class="text-center mb-4">@include('layouts.logo')</div>
          @endguest

          @foreach (['success' => 'success', 'error' => 'danger'] as $key => $colour)
            @if (session($key))
              <div class="alert alert-{{ $colour }}" role="alert">{{ session($key) }}</div>
            @endif
          @endforeach

          @yield('content')
        </div>
      </main>

      <footer class="footer footer-transparent d-print-none">
        <div class="container-xl text-center">
          Copyright &copy; {{ date('Y') }}
          <a href="https://adam.blakey.family/" class="link-secondary">Adam Blakey</a> for
          <a href="{{ config('app.owner_url') }}" class="link-secondary">{{ config('app.owner') }}</a>
          &middot; <a href="https://github.com/adam-blakey/bookererer" class="link-secondary">Source code</a>
        </div>
      </footer>
    </div>
  </div>
</body>
</html>
