<x-mail::message>
# {{ __('emails.recovery.title') }}

{{ __('emails.recovery.intro') }}

@foreach ($bookings as $booking)
**{{ $booking->reference }}** — {{ $booking->spa->name }}, {{ \App\Domain\Catalogue\Presentation::date($booking->start_at) }}

<x-mail::button :url="route('booking.show', ['locale' => in_array($booking->locale, config('hl.locales'), true) ? $booking->locale : config('hl.locales')[0], 'token' => $booking->manage_token])">
{{ __('emails.recovery.button', ['ref' => $booking->reference]) }}
</x-mail::button>
@endforeach

{{ __('emails.recovery.footer') }}

{{ config('app.name') }}
</x-mail::message>
