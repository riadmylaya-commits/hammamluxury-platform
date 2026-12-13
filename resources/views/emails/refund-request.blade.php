<x-mail::message>
# {{ __("emails.refund_request.$event.title", ['ref' => $booking->reference]) }}

{{ __("emails.refund_request.$event.intro", ['spa' => $booking->spa->name]) }}

**{{ __('booking.reference') }}{{ __('emails.colon') }}** {{ $booking->reference }}
**{{ __('booking.spa') }}{{ __('emails.colon') }}** {{ $booking->spa->name }}
**{{ __('emails.refund_request.amount') }}{{ __('emails.colon') }}** {{ \App\Domain\Catalogue\Presentation::money($request->amount, $request->currency) }}
**{{ __('emails.refund_request.reason') }}{{ __('emails.colon') }}** {{ $request->reason }}
@if($event !== 'requested' && $request->decision_note)
**{{ __('emails.refund_request.decision_note') }}{{ __('emails.colon') }}** {{ $request->decision_note }}
@endif

{{ __('emails.refund_request.no_payment') }}

<x-mail::button :url="$url">
{{ __("emails.refund_request.$event.button") }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
