<div>
@php($b = $booking)
@php($cur = config('hl.currency'))
@php($fmt = fn ($n) => number_format($n, fmod((float) $n, 1) ? 2 : 0, ',', "\u{A0}")."\u{A0}".$cur)
@php($feePaid = $b->status === 'cancelled' && (float) $b->cancel_fee > 0 && $b->payment_status === 'paid')
@php($feeOpen = $b->status === 'cancelled' && $b->confirmed_at && (float) $b->cancel_fee > 0 && in_array($b->payment_status, ['on_site', 'partial'], true))
@php($tone = ['waiting' => 'warn', 'confirmed' => 'ok', 'completed' => 'ok', 'declined' => 'bad', 'cancelled' => 'grey', 'expired' => 'grey', 'no_show' => 'grey', 'partner_no_show' => 'bad'][$b->status])
@if ($new && ($b->isWaiting() || $b->instantConfirmed()))
    <div class="check">✓</div>
    <h1 style="text-align:center;font-size:26px">{{ $b->instantConfirmed() ? __('ui.done_title_instant') : __('ui.done_title') }}</h1>
    <p class="muted" style="text-align:center">{{ __('ui.done_sub', ['email' => $b->email]) }}</p>
    <p class="muted small" style="text-align:center">{{ __('ui.done_keep_link') }}</p>
@else
    <h1 style="font-size:24px;margin-top:14px">{{ __($b->confirmed_at ? 'ui.booking_ref' : 'ui.request_ref', ['ref' => $b->reference]) }}</h1>
@endif
@if ($flash)<div class="notice ok" style="margin:10px 0">{{ $flash }}</div>@endif
@if ($error)<div class="notice bad" style="margin:10px 0">{{ $error }}</div>@endif

<div class="book-layout" style="margin-top:14px">
<div>
    <div class="card" style="padding:16px">
        <div class="row"><span class="chip {{ $tone }}">{{ $b->spa->isReferenced() && in_array($b->status, ['waiting', 'declined'], true) ? __('ui.status_referenced.'.$b->status) : $b->statusLabel() }}</span><span class="sp"></span><span class="muted small">{{ $b->reference }}</span></div>
        <p class="small" style="margin:10px 0 0">{{ __($b->status === 'cancelled' && ! $b->confirmed_at ? 'ui.request_cancelled_hint' : ($b->spa->isReferenced() && in_array($b->status, ['waiting', 'declined'], true) ? 'ui.status_hint_referenced.' : 'ui.status_hint.').$b->status, ['deadline' => \App\Domain\Catalogue\Presentation::dateTime($b->expires_at)]) }}@if ($b->isWaiting() && \App\Domain\Booking\BookingService::outsideServiceHours($b->created_at->toImmutable(), $b->spa)) {{ __('ui.night_hint', ['start' => \App\Domain\Catalogue\Presentation::dateTime(\App\Domain\Booking\BookingService::responseOpensAt($b->created_at->toImmutable(), $b->spa), true)]) }}@endif</p>
        @if ($b->isWaiting())<p class="notice ok small" style="margin:10px 0 0" data-pending-free>{{ __('ui.policy.pending_free') }}</p>@endif
        @if ($b->isWaiting() || $b->isConfirmed())
        <ul class="tl">
            <li data-on><i></i>{{ $b->instantConfirmed() ? __('ui.timeline_instant.sent') : __('ui.timeline.sent') }} · {{ \App\Domain\Catalogue\Presentation::dateTime($b->created_at) }}</li>
            <li @if ($b->isConfirmed()) data-on @endif><i></i>{{ $b->instantConfirmed() ? __('ui.timeline_instant.confirm') : ($b->spa->isReferenced() ? __('ui.timeline_referenced.confirm') : __('ui.timeline.confirm')) }}@if ($b->confirmed_at) · {{ \App\Domain\Catalogue\Presentation::dateTime($b->confirmed_at) }}@endif</li>
            <li><i></i>{{ __('ui.timeline.visit') }} · {{ \App\Domain\Catalogue\Presentation::dateTime($b->start_at, true) }}</li>
        </ul>
        @endif
        <p class="xs muted" style="margin:8px 0 0">{{ __('ui.morocco_time_all') }}</p>
    </div>

    <div class="card" style="padding:16px;margin-top:14px">
        <h3 style="font-size:17px">{{ $b->spa->name }}</h3>
        <div class="muted small">{{ $b->spa->area ? $b->spa->area.' · ' : '' }}{{ $b->spa->city }}</div>
        @if ($contact)
            <div class="divider"></div>
            <b class="small">{{ __('ui.spa_contact') }}</b>
            <div class="small">{{ $contact['address'] }}</div>
            @if ($contact['phone'] || $contact['whatsapp'])<div class="small">@if ($contact['phone'])<a href="tel:{{ $contact['phone'] }}">{{ \App\Domain\Phone\PhoneNumber::format($contact['phone']) }}</a>@endif @if ($wa = \App\Domain\Phone\PhoneNumber::whatsappUrl($contact['whatsapp'] ?: $contact['phone']))@if ($contact['phone'])· @endif<a href="{{ $wa }}" target="_blank" rel="noopener">WhatsApp</a>@endif</div>@endif
            @if ($contact['email'])<div class="small"><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></div>@endif
            @if ($contact['maps_url'])<div class="small"><a href="{{ $contact['maps_url'] }}" target="_blank" rel="noopener">{{ __('ui.directions') }}</a></div>@endif
        @elseif ($b->isWaiting())
            <div class="muted xs" style="margin-top:6px">{{ __('ui.contact_after') }}</div>
        @endif
    </div>

    @if ($b->status === 'completed' && ($rv = $b->review) && $rv->token)
        <div class="card" style="padding:16px;margin-top:14px;border-left:4px solid var(--brand)" id="review">
            @if ($rv->isInvited())
                <b class="small">{{ __('ui.review.cta_title') }}</b>
                <p class="small" style="margin:6px 0 10px">{{ __('ui.review.cta_body', ['spa' => $b->spa->name]) }}</p>
                <a class="btn sm" href="{{ route('review.form', $rv->token) }}">{{ __('ui.review.cta_button') }}</a>
            @else
                <b class="small">{{ __('ui.review.thanks_title') }}</b>
                <p class="small" style="margin:6px 0 0">{{ __('ui.review.status.'.$rv->status) }}</p>
            @endif
        </div>
    @endif

    @if ($b->isActive() || $b->status === 'cancelled')
        <div class="card" style="padding:16px;margin-top:14px" id="conditions">
            <b class="small">{{ __($b->status === 'cancelled' && $b->isRequest() ? 'partner.cancellation' : 'ui.policy.title') }}</b>
            @if (! ($b->status === 'cancelled' && $b->isRequest()))
            <p class="small" style="margin:6px 0">
                @if ($b->isNonRefundable())<span class="chip acc xs">{{ __('ui.policy.summary_nr', ['pct' => $b->nr_discount_pct]) }}</span> @if ($b->isWaiting()){{ __('ui.policy.once_confirmed') }} @endif{{ $b->status === 'cancelled' && ! $b->cancel_fee ? __('ui.policy.nr_booking_waived') : __('ui.policy.nr_booking', ['pct' => $b->nr_discount_pct, 'amount' => $fmt($b->total)]) }}
                @elseif ($b->cancellationToConfirm()){{ __('ui.policy.standard_desc_to_confirm') }}
                @else @if ($b->isWaiting()){{ __('ui.policy.once_confirmed') }} @endif{{ __('ui.policy.standard_desc', ['label' => \App\Domain\Policy\CancellationPolicy::label($b->cancellationHours())]) }} @if ($b->isActive()){{ \App\Domain\Policy\CancellationPolicy::deadlineNotice($b->freeCancellationUntil(), \App\Domain\Catalogue\Presentation::dateTime($b->freeCancellationUntil()), $fmt($b->total), null, $b->isWaiting()) }}@endif
                @endif
            </p>
            @endif
            @if ($b->status === 'cancelled')<p class="small" style="margin:6px 0;color:{{ $b->cancel_fee && ! $b->nothingDue() && ! $feePaid ? '#b42318' : '#1b7f4b' }}"><b>{{ $b->cancel_fee && ! $b->nothingDue() ? __($feePaid ? 'ui.policy.fee_settled' : 'ui.policy.fee_due', ['amount' => $fmt($b->cancel_fee)]) : __($b->confirmed_at ? 'ui.policy.cancelled_free' : 'ui.policy.request_cancelled_free') }}</b></p>@endif
            @if (! ($b->status === 'cancelled' && $b->isRequest()))<p class="xs muted" style="margin:0">{{ __($b->confirmed_at ? 'ui.policy.frozen' : 'ui.policy.frozen_request') }}</p>@endif
        </div>
    @endif

    @php($cr = $b->cancellationRequests->first())
    @if ($cr && ($cr->isPending() || $cr->decided_at?->gt(now()->subDays(30))))
        <div class="card" style="padding:16px;margin-top:14px;border-left:4px solid {{ $cr->isPending() ? '#d98e04' : ($cr->status === 'accepted' ? '#b42318' : '#1a7f4b') }}" id="cancellation">
            <b class="small">{{ __('ui.cancel_request_title') }}</b>
            <p class="small" style="margin:6px 0">{{ __('ui.cancel_request_intro', ['spa' => $b->spa->name, 'date' => \App\Domain\Catalogue\Presentation::dateTime($cr->created_at)]) }}@if ($cr->isPending()) {{ __('ui.cancel_request_stays_confirmed') }}@endif</p>
            <blockquote class="small" style="margin:6px 0;padding:8px 12px;background:#f6f1ea;border-radius:8px">{{ $cr->reason }}</blockquote>
            @if ($cr->isPending() && $cr->hasOpenProposal())
                <div style="margin:8px 0;padding:10px 12px;background:#eef6f0;border-radius:8px">
                    <p class="small" style="margin:0"><b>{{ __('ui.proposal_title') }}</b> {{ __('ui.proposal_intro', ['date' => \App\Domain\Catalogue\Presentation::dateTime($cr->proposed_start_at, true)]) }}</p>
                    @if ($cr->proposal_note)<blockquote class="small" style="margin:6px 0;padding:6px 10px;background:#fff;border-radius:6px">{{ $cr->proposal_note }}</blockquote>@endif
                    <p class="small" style="margin:6px 0">{{ __('ui.proposal_ask') }}</p>
                    <div class="row" style="gap:8px;flex-wrap:wrap">
                        <button class="btn sm" type="button" wire:click="respondProposal('accepted')" wire:loading.attr="disabled">{{ __('ui.proposal_accept') }}</button>
                        <button class="btn sec sm" type="button" wire:click="respondProposal('refused')" wire:loading.attr="disabled">{{ __('ui.proposal_refuse') }}</button>
                    </div>
                    <p class="xs muted" style="margin-top:6px">{{ __('ui.proposal_note') }}</p>
                </div>
            @elseif ($cr->isPending())
                @if ($cr->proposal_response === 'refused')
                    <p class="small"><b>{{ __('ui.cancel_request_your_answer') }}</b> {{ __('ui.proposal_refused_answer') }} · {{ __('ui.cancel_request_waiting_admin') }}</p>
                @elseif ($cr->client_response)
                    <p class="small"><b>{{ __('ui.cancel_request_your_answer') }}</b> {{ __('ui.cancel_request_answers.'.$cr->client_response) }} · {{ __('ui.cancel_request_waiting_admin') }}</p>
                @else
                    <p class="small">{{ __('ui.cancel_request_ask') }}</p>
                    <div class="row" style="gap:8px;flex-wrap:wrap">
                        <button class="btn sm" type="button" wire:click="respondCancellation('accepted')" wire:loading.attr="disabled">{{ __('ui.cancel_request_accept') }}</button>
                        <button class="btn sec sm" type="button" wire:click="respondCancellation('refused')" wire:loading.attr="disabled">{{ __('ui.cancel_request_refuse') }}</button>
                    </div>
                    <p class="xs muted" style="margin-top:6px">{{ __('ui.cancel_request_note') }}</p>
                @endif
            @else
                <p class="small"><b>{{ __('ui.cancel_request_decision.'.$cr->status) }}</b></p>
            @endif
        </div>
    @endif

    @if ($b->isActive() || $b->status === 'completed' || $b->messages->isNotEmpty())
        <div class="card" style="padding:16px;margin-top:14px" id="messages">
            <h3 style="font-size:17px">{{ __('ui.messages_title') }}</h3>
            <p class="muted xs" style="margin:4px 0 10px">{{ ($b->isActive() || $b->status === 'completed') ? __($b->confirmed_at ? 'ui.messages_help' : 'ui.messages_help_request', ['spa' => $b->spa->name]) : __($b->confirmed_at ? 'ui.messages_closed' : 'ui.messages_closed_request') }}</p>
            <div class="hl-thread">
                @forelse ($b->messages as $m)
                    <div class="hl-msg {{ $m->sender === 'client' ? 'hl-msg-me' : '' }}" wire:key="msg-{{ $m->id }}">
                        <div class="xs muted">{{ $m->sender === 'client' ? __('ui.you') : $b->spa->name }} · {{ \App\Domain\Catalogue\Presentation::dateTime($m->created_at) }}</div>
                        <p style="margin:2px 0 0;white-space:pre-line">{{ $m->body }}</p>
                    </div>
                @empty
                    <p class="small muted">{{ __('ui.no_messages') }}</p>
                @endforelse
            </div>
            @if ($b->isActive() || $b->status === 'completed')
                <form wire:submit="sendMessage" style="margin-top:10px">
                    <textarea wire:model="messageBody" rows="3" maxlength="2000" required placeholder="{{ __('ui.message_placeholder') }}" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:10px;font:inherit"></textarea>
                    <div class="row" style="justify-content:flex-end;margin-top:6px"><button class="btn sm" type="submit" wire:loading.attr="disabled">{{ __('ui.send_message') }}</button></div>
                </form>
            @endif
        </div>
        <style>.hl-thread{display:flex;flex-direction:column;gap:8px;max-height:360px;overflow:auto}.hl-msg{background:#f6f1ea;border-radius:12px;padding:8px 12px;max-width:85%;font-size:14px}.hl-msg-me{align-self:flex-end;background:#e8f3ec}</style>
    @endif

    @if ($b->canCancel('client'))
        <div style="margin-top:14px" x-data="{ ask: false }">
            <button class="btn bad sm" type="button" x-show="!ask" x-on:click="ask = true">{{ __($b->isWaiting() ? 'ui.cancel_request' : 'ui.cancel_booking') }}</button>
            <div class="row" x-show="ask" x-cloak><span class="small">{{ $b->cancelFeeNow() <= 0 ? __('ui.policy.cancel_free_confirm') : __('ui.policy.cancel_fee_confirm', ['amount' => $fmt($b->total)]) }}</span><button class="btn bad sm" type="button" wire:click="cancel" wire:loading.attr="disabled">{{ __($b->isWaiting() ? 'ui.cancel_request' : 'ui.cancel_booking') }}</button><button class="btn ghost sm" type="button" x-on:click="ask = false">{{ __('ui.back') }}</button></div>
        </div>
    @else
        <a class="btn sec sm" style="margin-top:14px" href="{{ route('spa.show', ['spa' => $b->spa->slug]) }}">{{ __('ui.book_again') }}</a>
    @endif
</div>
<aside class="card recap">
    <h3>{{ __('ui.recap') }}</h3>
    <dl>
        @foreach ($b->localizedLines() as $l)
            <dt>{{ count($b->quote['lines']) > 1 ? __('ui.person_n', ['n' => $l['participant_no']]) : __('ui.recap_treatment') }}</dt>
            <dd>{{ $l['treatment_name'] }}@if ($l['party'] > 1) ×{{ $l['party'] }}@endif @foreach ($l['extras'] as $e)<br><span class="xs muted">+ {{ $e['name'] }}@if ($e['qty'] > 1) ×{{ $e['qty'] }}@endif</span>@endforeach</dd>
        @endforeach
        <dt>{{ __('ui.recap_date') }}</dt><dd>{{ \App\Domain\Catalogue\Presentation::date($b->start_at, true, true) }}</dd>
        <dt>{{ __('ui.recap_time') }}</dt><dd>{{ $b->start_at->format('H:i') }} → {{ $b->end_at->format('H:i') }} <span class="xs muted tznote">({{ __('ui.morocco_time') }})</span></dd>
        <dt>{{ __('ui.recap_party') }}</dt><dd>{{ $b->party }}</dd>
        <dt>{{ __('ui.recap_duration') }}</dt><dd>{{ $b->duration_min }}&nbsp;{{ __('ui.min') }}</dd>
        <dt>{{ __('ui.recap_customer') }}</dt><dd>{{ $b->first_name }} {{ $b->last_name }}</dd>
        @if ($b->hotel)<dt>{{ __('ui.hotel') }}</dt><dd>{{ $b->hotel }}</dd>@endif
    </dl>
    @if (in_array($b->status, ['declined', 'expired'], true) || ($b->status === 'cancelled' && $b->nothingDue()))
    <dl><dt>{{ __('ui.initial_price') }}</dt><dd>{{ $fmt($b->total) }}</dd></dl>
    <div class="tot"><span>{{ __('ui.amount_due') }}</span><span>{{ $fmt(0) }}</span></div>
    @elseif ($feePaid)
    <dl><dt>{{ __('ui.initial_price') }}</dt><dd>{{ $fmt($b->total) }}</dd><dt>{{ __('ui.fee_settled') }}</dt><dd>{{ $fmt($b->cancel_fee) }}</dd></dl>
    <div class="tot"><span>{{ __('ui.amount_remaining') }}</span><span>{{ $fmt(0) }}</span></div>
    @elseif ($b->status === 'cancelled')
    <dl><dt>{{ __('ui.initial_price') }}</dt><dd>{{ $fmt($b->total) }}</dd></dl>
    <div class="tot"><span>{{ __('ui.fee_due_venue') }}</span><span>{{ $fmt($b->cancel_fee) }}</span></div>
    @else
    <div class="tot"><span>{{ __('ui.recap_total') }}</span><span>{{ $fmt($b->total) }}</span></div>
    @endif
    @if ($b->nrSaving() > 0)<div class="xs muted" style="text-align:end">{{ __('ui.policy.non_refundable') }} · {{ __('ui.policy.nr_saving', ['amount' => $fmt($b->nrSaving())]) }}</div>@endif
    <div class="xs muted" style="text-align:end">{{ $b->nothingDue() || $feePaid ? __('ui.nothing_due') : ($b->status === 'cancelled' && $b->payment_status === 'on_site' ? __('ui.fee_pay_venue') : ($b->payment_status === 'on_site' ? __('ui.pay_on_site') : __('partner.payment_statuses.'.$b->payment_status))) }}</div>
</aside>
</div>
</div>
