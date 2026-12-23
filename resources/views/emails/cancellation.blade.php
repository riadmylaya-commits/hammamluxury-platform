<x-mail::message>
# {{ __("emails.cancellation.$event.$audience.title", ['ref' => $booking->reference, 'spa' => $booking->spa->name]) }}

{{ __("emails.cancellation.$event.$audience.intro", ['ref' => $booking->reference, 'spa' => $booking->spa->name, 'name' => $booking->customerName(), 'response' => __('emails.cancellation.response.'.($request->client_response ?? 'none'))]) }}

<x-mail::details :rows="[
    'reference' => [__('booking.reference'), $booking->reference],
    'spa' => [__('booking.spa'), $booking->spa->name],
    'date' => [__('booking.date'), \App\Domain\Catalogue\Presentation::date($booking->start_at)],
    'time' => [__('emails.rows.time'), $booking->start_at->format('H:i').' → '.$booking->end_at->format('H:i').' ('.__('ui.morocco_time').')'],
]" />

@if($event === 'requested')
**{{ __('emails.cancellation.reason') }}{{ __('emails.colon') }}** {{ $request->reason }}
@endif
@if($event === 'proposed' && $request->proposed_start_at)
**{{ __('emails.cancellation.proposed_date') }}{{ __('emails.colon') }}** {{ \App\Domain\Catalogue\Presentation::date($request->proposed_start_at) }} · {{ $request->proposed_start_at->format('H:i') }} ({{ __('ui.morocco_time') }})
@if($request->proposal_note)
**{{ __('emails.cancellation.proposal_note') }}{{ __('emails.colon') }}** {{ $request->proposal_note }}
@endif
@endif
@if($event === 'refused' && $request->decision_note)
**{{ __('emails.cancellation.decision_note') }}{{ __('emails.colon') }}** {{ $request->decision_note }}
@endif

<x-mail::button :url="$url">
{{ __("emails.cancellation.button.$audience") }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
