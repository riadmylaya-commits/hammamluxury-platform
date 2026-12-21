<x-mail::message>
@php($vars = ['ref' => $booking->reference, 'spa' => $booking->spa->name, 'name' => $booking->customerName()])
# {{ __("emails.message.$textAudience.title", $vars) }}

{{ __("emails.message.$textAudience.intro", $vars) }}

> {{ \Illuminate\Support\Str::limit($message->body, 300) }}

<x-mail::details :rows="[
    'reference' => [__('booking.reference'), $booking->reference],
    'spa' => [__('booking.spa'), $booking->spa->name],
    'date' => [__('booking.date'), \App\Domain\Catalogue\Presentation::date($booking->start_at)],
    'time' => [__('emails.rows.time'), $booking->start_at->format('H:i').' → '.$booking->end_at->format('H:i').' ('.__('ui.morocco_time').')'],
]" />

<x-mail::button :url="$url">
{{ __('emails.message.button') }}
</x-mail::button>

{{ __('emails.message.footer') }}

{{ config('app.name') }}
</x-mail::message>
