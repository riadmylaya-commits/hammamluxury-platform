<x-mail::message>
# {{ __('emails.guest_report.title') }}

{{ __('emails.guest_report.intro', ['spa' => $booking->spa->name, 'ref' => $booking->reference]) }}

**{{ __('booking.reference') }}{{ __('emails.colon') }}** {{ $booking->reference }}
**{{ __('booking.spa') }}{{ __('emails.colon') }}** {{ $booking->spa->name }}
**{{ __('booking.date') }}{{ __('emails.colon') }}** {{ \App\Domain\Catalogue\Presentation::date($booking->start_at) }} · {{ $booking->start_at->format('H:i') }}
**{{ __('emails.guest_report.category') }}{{ __('emails.colon') }}** {{ __('admin.incident_categories.'.$incident->category) }}

> {{ $incident->description }}

<x-mail::button :url="$url">
{{ __('emails.guest_report.button') }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
