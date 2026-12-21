<x-mail::message>
# {{ __('emails.recovery.title') }}

{{ __('emails.recovery.intro') }}

@foreach ($bookings as $booking)
<x-mail::details :rows="[
    'reference' => [__('booking.reference'), $booking->reference],
    'spa' => [__('booking.spa'), $booking->spa->name],
    'date' => [__('booking.date'), \App\Domain\Catalogue\Presentation::date($booking->start_at)],
    'time' => [__('emails.rows.time'), $booking->start_at->format('H:i').' → '.$booking->end_at->format('H:i').' ('.__('ui.morocco_time').')'],
]" />

<x-mail::button :url="route('booking.show', ['locale' => in_array($booking->locale, config('hl.locales'), true) ? $booking->locale : config('hl.locales')[0], 'token' => $booking->manage_token])">
{{ __('emails.recovery.button', ['ref' => $booking->reference]) }}
</x-mail::button>
@endforeach

{{ __('emails.recovery.footer') }}

{{ config('app.name') }}
</x-mail::message>
