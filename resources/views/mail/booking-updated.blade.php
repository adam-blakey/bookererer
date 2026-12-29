<x-mail::message>
{{-- Not a Markdown heading: that would format any * or _ in the name. --}}
<h1>{{ $booking->status->emailHeading($booking->ensemble->name) }}</h1>

Updated {{ $booking->updated_datetime->format('Y-m-d H:i') }}

<table width="100%" cellpadding="4">
<tr><td>Title: </td><td align="right"><strong>{{ $booking->name }}</strong></td></tr>
<tr><td>Date and time: </td><td align="right"><strong>{{ $booking->dateRange() }}</strong></td></tr>
<tr><td>Location: </td><td align="right"><strong>{{ $booking->location }}</strong></td></tr>
<tr><td>Ensemble: </td><td align="right"><strong>{{ $booking->ensemble->name }}</strong></td></tr>
</table>

<x-mail::button :url="route('bookings.index')">
View latest updates
</x-mail::button>

[View this email online]({{ route('bookings.email', [$booking, $booking->status]) }})

You are receiving this email because you are working with [{{ config('app.owner') }}]({{ config('app.owner_url') }}). If this is incorrect, or you have any issues, please email [Adam Blakey](mailto:adam@blakey.family).
</x-mail::message>
