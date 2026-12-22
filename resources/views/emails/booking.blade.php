<x-mail::message>
@php($money = fn ($v) => \App\Domain\Catalogue\Presentation::money($v, $booking->currency))
{{-- Annulation sans frais ou frais déjà réglés : aucune condition de frais potentiels, seul le montant réellement dû est indiqué. --}}
@php($feeDue = (float) $booking->cancel_fee > 0 && ! in_array($booking->payment_status, ['paid', 'refunded'], true))
# {{ __('emails.'.$textEvent.'.'.$textAudience.'.title', ['ref' => $booking->reference, 'spa' => $booking->spa->name]) }}

{{ __('emails.'.$textEvent.'.'.$textAudience.'.intro', ['spa' => $booking->spa->name, 'name' => $booking->customerName(), 'phone' => $booking->spa->phone, 'whatsapp' => $booking->spa->whatsapp ?: $booking->spa->phone]) }}

@php($services = array_map(fn ($line) => $line['party'].' × '.$line['treatment_name'].($line['extras'] ? ' (+ '.implode(', ', array_map(fn ($e) => $e['name'], $line['extras'])).')' : ''), $booking->localizedLines()))
{{-- Après annulation, refus ou expiration : le montant de la réservation n'est plus à payer, seul le montant réellement dû est mis en avant (0 quand aucun frais). Même montant que dans les finances du partenaire (amountDue). --}}
@php($closed = in_array($event, ['declined', 'expired', 'cancelled'], true))
@php($rows = [
    'reference' => [__('booking.reference'), $booking->reference],
    'spa' => [__('booking.spa'), $booking->spa->name],
    'date' => [__('booking.date'), \App\Domain\Catalogue\Presentation::date($booking->start_at)],
    'time' => [__('emails.rows.time'), $booking->start_at->format('H:i').' → '.$booking->end_at->format('H:i').' ('.__('ui.morocco_time').')'],
    'people' => [__('booking.people'), $booking->party],
    'services' => [__('emails.rows.services'), $services],
    $closed ? 'initial' : 'total' => [__('emails.rows.'.($closed ? 'initial' : 'total')), $money($booking->total)],
] + ($closed ? ['total' => [__('emails.rows.due'), $money($event === 'cancelled' && $feeDue ? $booking->amountDue() : 0)]] : [])
  + ($event === 'confirmed' ? ['payment' => [__('emails.rows.payment'), __('emails.rows.pay_direct'.($audience === 'partner' ? '_partner' : ''))]] : []))
<x-mail::details :rows="$rows" />

<x-mail::panel>
**{{ __('emails.rows.cancellation_terms') }}**

@if(in_array($event, ['declined', 'expired'], true))
{{ __('emails.fee.none_due') }}
@elseif($event !== 'cancelled' || $feeDue)
@if($booking->isNonRefundable())@if($booking->status === 'waiting'){{ __($audience === 'partner' ? 'ui.policy.pending_free_partner' : 'ui.policy.pending_free') }} {{ __('ui.policy.once_confirmed') }} @endif{{ __('ui.policy.nr_booking', ['pct' => $booking->nr_discount_pct, 'amount' => $money($booking->total)]) }} @elseif($booking->cancellationToConfirm()){{ __('ui.policy.standard_desc_to_confirm') }}@else @if($booking->status === 'waiting'){{ __($audience === 'partner' ? 'ui.policy.pending_free_partner' : 'ui.policy.pending_free') }} {{ __('ui.policy.once_confirmed') }} @endif{{ __('ui.policy.standard_desc', ['label' => \App\Domain\Policy\CancellationPolicy::label($booking->cancellationHours())]) }}@if($booking->isActive()) {{ \App\Domain\Policy\CancellationPolicy::deadlineNotice($booking->freeCancellationUntil(), \App\Domain\Catalogue\Presentation::dateTime($booking->freeCancellationUntil(), true), $money($booking->total), null, $booking->status === 'waiting') }}@endif @endif

@endif
@if($event === 'cancelled')
**{{ __('emails.fee.label') }}{{ __('emails.colon') }}** {{ (float) $booking->cancel_fee > 0 && $booking->payment_status !== 'refunded' ? __($booking->payment_status === 'paid' ? 'emails.fee.settled' : 'emails.fee.due', ['amount' => $money($booking->cancel_fee)]) : __('emails.fee.free') }}
@endif
</x-mail::panel>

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
{{ __('emails.created.client_last_minute'.(\App\Domain\Booking\BookingService::outsideServiceHours($booking->created_at->toImmutable(), $booking->spa) ? '_night' : ''), ['minutes' => config('hl.last_minute.response_minutes'), 'start' => \App\Domain\Catalogue\Presentation::dateTime(\App\Domain\Booking\BookingService::responseOpensAt($booking->created_at->toImmutable(), $booking->spa), true)]) }}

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
**{{ __('emails.created.partner_last_minute'.(\App\Domain\Booking\BookingService::outsideServiceHours($booking->created_at->toImmutable(), $booking->spa) ? '_night' : ''), ['minutes' => config('hl.last_minute.response_minutes'), 'start' => \App\Domain\Catalogue\Presentation::dateTime(\App\Domain\Booking\BookingService::responseOpensAt($booking->created_at->toImmutable(), $booking->spa), true)]) }}**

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
