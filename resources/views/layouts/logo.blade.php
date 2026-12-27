@if (config('app.logo_url'))
  <img src="{{ config('app.logo_url') }}" height="36" alt="{{ config('app.name') }}">
@else
  <strong>{{ config('app.name') }}</strong>
@endif
