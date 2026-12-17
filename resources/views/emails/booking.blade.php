<x-mail::message>
@php($money = fn ($v) => \App\Domain\Catalogue\Presentation::money($v, $booking->currency))
{{-- Annulation sans frais ou frais déjà réglés : aucune condition de frais potentiels, seul le montant réellement dû est indiqué. --}}
@php($feeDue = (float) $booking->cancel_fee > 0 && ! in_array($booking->payment_status, ['paid', 'refunded'], true))
# {{ __('emails.'.$textEvent.'.'.$textAudience.'.title', ['ref' => $booking->reference, 'spa' => $booking->spa->name]) }}

{{ __('emails.'.$textEvent.'.'.$textAudience.'.intro', ['spa' => $booking->spa->name, 'name' => $booking->customerName(), 'phone' => $booking->spa->phone, 'whatsapp' => $booking->spa->whatsapp ?: $booking->spa->phone]) }}

**{{ __('booking.reference') }}{{ __('emails.colon') }}** {{ $booking->reference }}
**{{ __('booking.spa') }}{{ __('emails.colon') }}** {{ $booking->spa->name }}
**{{ __('booking.date') }}{{ __('emails.colon') }}** {{ \App\Domain\Catalogue\Presentation::date($booking->start_at) }} · {{ $booking->start_at->format('H:i') }} → {{ $booking->end_at->format('H:i') }} ({{ __('ui.morocco_time') }})
**{{ __('booking.people') }}{{ __('emails.colon') }}** {{ $booking->party }}
**{{ __('booking.total') }}{{ __('emails.colon') }}** {{ $money($booking->total) }}
@if(in_array($event, ['declined', 'expired'], true))
**{{ __('emails.fee.label') }}{{ __('emails.colon') }}** {{ __('emails.fee.none_due') }}
@elseif($event !== 'cancelled' || $feeDue)
**{{ __('booking.conditions') }}{{ __('emails.colon') }}** @if($booking->isNonRefundable()){{ __('ui.policy.nr_booking', ['pct' => $booking->nr_discount_pct, 'amount' => $money($booking->total)]) }}@if($booking->status === 'waiting') {{ __('ui.policy.pending_free') }}@endif @elseif($booking->cancellationToConfirm()){{ __('ui.policy.standard_desc_to_confirm') }}@else{{ __('ui.policy.standard_desc', ['label' => \App\Domain\Policy\CancellationPolicy::label($booking->cancellationHours())]) }}@if($booking->isActive()) {{ \App\Domain\Policy\CancellationPolicy::deadlineNotice($booking->freeCancellationUntil(), \App\Domain\Catalogue\Presentation::dateTime($booking->freeCancellationUntil(), true), $money($booking->total), null, $booking->status === 'waiting') }}@endif @endif
@endif
@if($event === 'cancelled')
**{{ __('emails.fee.label') }}{{ __('emails.colon') }}** {{ (float) $booking->cancel_fee > 0 && $booking->payment_status !== 'refunded' ? __($booking->payment_status === 'paid' ? 'emails.fee.settled' : 'emails.fee.due', ['amount' => $money($booking->cancel_fee)]) : __('emails.fee.free') }}
@endif

@foreach($booking->quote['lines'] as $line)
- {{ $line['party'] }} × {{ $line['treatment_name'] }}@if($line['extras']) (+ {{ implode(', ', array_map(fn($e) => $e['name'], $line['extras'])) }})@endif
@endforeach

@if($audience === 'client' && (in_array($event, ['created', 'confirmed']) || ($event === 'cancelled' && $booking->contactVisible())))
<x-mail::button :url="route('booking.show', ['locale' => $booking->locale, 'token' => $booking->manage_token])">
{{ __($booking->isRequest() ? 'booking.follow_request' : 'booking.follow') }}
</x-mail::button>
@if($event === 'cancelled')
{{ __('emails.fee.contact_on_tracking') }}

@endif
@endif
@if($audience === 'client' && $event === 'created' && $booking->status === 'waiting' && $booking->expires_at)
@if($booking->last_minute)
{{ __('emails.created.client_last_minute'.(\App\Domain\Booking\BookingService::outsideServiceHours($booking->created_at->toImmutable()) ? '_night' : ''), ['minutes' => config('hl.last_minute.response_minutes'), 'open' => config('hl.admin_hours')[0]]) }}

@endif
{{ __('emails.created.client_deadline', ['until' => $booking->expires_at->locale(app()->getLocale())->translatedFormat(__('emails.deadline_format'))]) }}
@endif
@if($audience === 'client' && in_array($event, ['declined', 'expired'], true))
<x-mail::button :url="route('search', ['locale' => $booking->locale])">
{{ __('emails.expired.search_other') }}
</x-mail::button>
@endif
@if($audience === 'partner' && $event === 'created')
@if($booking->last_minute)
**{{ __('emails.created.partner_last_minute'.(\App\Domain\Booking\BookingService::outsideServiceHours($booking->created_at->toImmutable()) ? '_night' : ''), ['minutes' => config('hl.last_minute.response_minutes'), 'open' => config('hl.admin_hours')[0]]) }}**

@endif
@if($booking->last_minute)
{{ __('emails.created.partner_last_minute_deadline', ['minutes' => config('hl.last_minute.response_minutes'), 'open' => config('hl.admin_hours')[0], 'close' => config('hl.admin_hours')[1], 'until' => \App\Domain\Catalogue\Presentation::dateTime($booking->expires_at, true)]) }}
@else
{{ __('emails.created.'.$textAudience.'.deadline', ['hours' => $booking->spa->waitingTtlHours(), 'open' => config('hl.admin_hours')[0], 'close' => config('hl.admin_hours')[1], 'until' => \App\Domain\Catalogue\Presentation::dateTime($booking->expires_at, true)]) }}
@endif
@endif
@if($audience === 'partner')
<x-mail::button :url="$booking->partnerUrl()">
{{ __('emails.partner_button') }}
</x-mail::button>
@endif

{{ config('app.name') }}
</x-mail::message>
