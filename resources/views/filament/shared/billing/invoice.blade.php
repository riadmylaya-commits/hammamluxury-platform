@php
    $fmt = fn ($v) => \App\Domain\Catalogue\Presentation::ltr((app()->getLocale() === 'en' ? number_format((float) $v, 2, '.', ',') : number_format((float) $v, 2, ',', "\u{00A0}"))."\u{00A0}".$invoice->currency);
    $tz = config('hl.timezone');
@endphp
<div class="space-y-6">
    <x-filament::section>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-4">
            <div><dt class="text-gray-500">{{ __('billing.invoice_number') }}</dt><dd class="font-mono font-semibold">{{ $invoice->label() }}</dd></div>
            <div><dt class="text-gray-500">{{ __('partner.status') }}</dt><dd><x-filament::badge :color="$invoice->isDraft() ? 'gray' : ($invoice->status === 'paid' ? 'success' : ($invoice->status === 'overdue' ? 'danger' : 'warning'))">{{ __('billing.invoice_status_'.$invoice->status) }}</x-filament::badge></dd></div>
            <div><dt class="text-gray-500">{{ __('billing.period') }}</dt><dd>{{ preg_replace('/^(\d{4})-(\d{2})$/', '$2/$1', (string) $invoice->period) }}</dd></div>
            <div><dt class="text-gray-500">{{ __('billing.partner') }}</dt><dd>{{ $invoice->partner_snapshot['company_name'] ?? $invoice->partner->company_name }}</dd></div>
            <div><dt class="text-gray-500">{{ __('billing.issued_at') }}</dt><dd>{{ $invoice->issued_at?->setTimezone($tz)->format('d/m/Y H:i') ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">{{ __('billing.due_at') }}</dt><dd>{{ $invoice->due_at?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">{{ __('billing.pdf_status') }}</dt><dd>{{ $invoice->pdf_status ? __('billing.pdf_'.$invoice->pdf_status) : '—' }}@if ($invoice->pdf_error) <span class="text-danger-600">· {{ $invoice->pdf_error }}</span>@endif</dd></div>
            <div><dt class="text-gray-500">{{ __('billing.issued_by') }}</dt><dd>{{ $invoice->issuedBy?->name ?? '—' }}</dd></div>
            @if ($invoice->isIssued())
                <div><dt class="text-gray-500">{{ __('billing.total_ttc') }}</dt><dd class="font-semibold">{{ $fmt($invoice->total_ttc) }}</dd></div>
                <div><dt class="text-gray-500">{{ __('billing.paid_amount') }}</dt><dd>{{ $fmt($invoice->paid_amount) }}</dd></div>
                @if ($invoice->credited_amount > 0)<div><dt class="text-gray-500">{{ __('billing.credited_amount') }}</dt><dd>{{ $fmt($invoice->credited_amount) }}</dd></div>@endif
                <div><dt class="text-gray-500">{{ __('billing.balance') }}</dt><dd class="font-semibold {{ $invoice->balance > 0 ? 'text-warning-600' : 'text-success-600' }}">{{ $fmt($invoice->balance) }}</dd></div>
                <div><dt class="text-gray-500">{{ __('billing.paid_at') }}</dt><dd>{{ $invoice->paid_at?->setTimezone($tz)->format('d/m/Y H:i') ?? '—' }}</dd></div>
            @endif
        </dl>
    </x-filament::section>

    @if ($invoice->isIssued())
        @php
            $sumPayments = $invoice->payments()->with('overpayment')->get();
            $cashIn = (float) $sumPayments->where('method', '!=', \App\Models\InvoicePayment::METHOD_CREDIT)->sum('amount');
            $creditIn = (float) $sumPayments->where('method', \App\Models\InvoicePayment::METHOD_CREDIT)->sum('amount');
            $over = (float) $sumPayments->sum(fn ($p) => (float) ($p->overpayment->amount ?? 0));
            $overIds = $sumPayments->map(fn ($p) => $p->overpayment?->id)->filter()->all();
            $overCredits = $overIds ? \App\Models\PartnerCredit::whereIn('overpayment_id', $overIds)->get() : collect();
            // Avoir émis sur une facture déjà réglée : l'excédent devient un crédit partenaire rattaché à l'avoir.
            $noteCredits = \App\Models\PartnerCredit::whereIn('credit_note_id', $invoice->creditNotes()->pluck('id'))->where('status', '!=', \App\Models\PartnerCredit::STATUS_REVERSED)->get();
            $noteCredit = (float) $noteCredits->sum('amount');
            $overCredits = $overCredits->concat($noteCredits);
            $rows = [
                ['billing.sum_initial', (float) $invoice->total_ttc, false],
                ['billing.sum_credit_notes', -(float) $invoice->credited_amount, false],
                ['billing.sum_net', (float) $invoice->total_ttc - (float) $invoice->credited_amount, true],
                ['billing.sum_payments', -$cashIn, false],
                ['billing.sum_credits_applied', -$creditIn, false],
                ['billing.sum_overpayment', $over, false],
                ['billing.sum_credit_from_notes', $noteCredit, false],
                ['billing.balance', (float) $invoice->balance, true],
            ];
        @endphp
        <x-filament::section :heading="__('billing.sum_heading')">
            <dl class="text-sm" style="max-width:32rem">
                @foreach ($rows as [$label, $value, $strong])
                    @continue(! $strong && abs($value) < 0.005 && $label !== 'billing.sum_initial' && $label !== 'billing.sum_payments')
                    <div style="display:flex;justify-content:space-between;gap:1rem;padding:.3rem 0;{{ $strong ? 'border-top:1px solid #e5e7eb;font-weight:600' : '' }}">
                        <dt class="{{ $strong ? '' : 'text-gray-500' }}">{{ __($label) }}</dt>
                        <dd style="white-space:nowrap">{{ $value < 0 ? '− '.$fmt(abs($value)) : $fmt($value) }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($over + $noteCredit > 0)
                <p class="text-xs text-gray-500" style="margin-top:.5rem">{{ __('billing.sum_overpayment_note', ['applied' => $fmt($overCredits->sum('applied_amount')), 'refunded' => $fmt($overCredits->sum('refunded_amount')), 'remaining' => $fmt($overCredits->sum(fn ($c) => $c->remaining()))]) }}</p>
            @endif
        </x-filament::section>
        @php($payments = $invoice->payments()->with(['confirmedBy', 'reversedBy', 'overpayment'])->get())
        <x-filament::section :heading="__('billing.payment_history')">
            @if ($payments->isEmpty())
                <p class="text-sm text-gray-500">{{ __('billing.no_payments') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm hl-rt">
                        <thead>
                            <tr class="text-start text-gray-500">
                                <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.paid_on') }}</th>
                                <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.method') }}</th>
                                <th class="text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.amount') }}</th>
                                <th class="text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.balance_after') }}</th>
                                <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.reference') }}</th>
                                <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.receipt') }}</th>
                                <th style="padding:.25rem 0 .25rem 1rem">{{ __('billing.confirmed_by') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $p)
                                <tr class="border-t border-gray-100 dark:border-gray-800 {{ $p->isReversal() ? 'text-gray-500' : '' }}">
                                    <td data-label="{{ __('billing.paid_on') }}" style="padding:.5rem .75rem .5rem 0" class="hl-wide">{{ $p->paid_on->format('d/m/Y') }}
                                        @if ($p->isReversal())<div class="text-xs text-danger-600">{{ __('billing.reversal_of', ['id' => $p->reverses_payment_id]) }} · {{ $p->reversal_reason }}</div>@endif
                                        @if ($p->reversedBy)<div class="text-xs text-danger-600">{{ __('billing.reversed') }}</div>@endif
                                        @if ($p->overpayment)<div class="text-xs text-warning-600">{{ __('billing.overpayment') }} : {{ $fmt($p->overpayment->amount) }} · {{ $p->overpayment->displayStatusLabel() }}</div>@endif
                                    </td>
                                    <td data-label="{{ __('billing.method') }}" style="padding:.5rem .75rem .5rem 0">{{ __('billing.method_'.$p->method) }}</td>
                                    <td data-label="{{ __('billing.amount') }}" class="text-end font-semibold {{ $p->amount < 0 ? 'text-danger-600' : '' }}" style="padding:.5rem .75rem .5rem 0">{{ $fmt($p->amount) }}</td>
                                    <td data-label="{{ __('billing.balance_after') }}" class="text-end" style="padding:.5rem .75rem .5rem 0">{{ $fmt($p->balance_after) }}</td>
                                    <td data-label="{{ __('billing.reference') }}" style="padding:.5rem .75rem .5rem 0" class="hl-wide">{{ $p->reference ?? '—' }}@if ($p->note)<div class="text-xs text-gray-500">{{ $p->note }}</div>@endif</td>
                                    <td data-label="{{ __('billing.receipt') }}" style="padding:.5rem .75rem .5rem 0" class="hl-wide">
                                        @if ($p->receipt_number)
                                            <span class="font-mono">{{ $p->receipt_number }}</span>
                                            @if ($p->receipt_status === 'ready' && ! empty($receiptAction))
                                                <div>{{ $receiptAction(['payment' => $p->id]) }}</div>
                                                @if (! empty($receiptTranslationAction))<div>{{ $receiptTranslationAction(['payment' => $p->id]) }}</div>@endif
                                            @elseif ($p->receipt_status)
                                                <div class="text-xs text-gray-500">{{ __('billing.pdf_'.$p->receipt_status) }}@if ($p->receipt_error) · <span class="text-danger-600">{{ $p->receipt_error }}</span>@endif</div>
                                            @endif
                                        @elseif ($p->amount > 0 && ! $p->isCreditApplication() && ! $p->isReversal())
                                            <span class="text-xs text-gray-500">{{ __('billing.receipt_not_issued') }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td data-label="{{ __('billing.confirmed_by') }}" style="padding:.5rem 0 .5rem 1rem" class="hl-wide">{{ auth()->user()?->isAdmin() ? $p->confirmedBy?->name : __('billing.receipt_confirmed_by_admin') }}<div class="text-xs text-gray-500">{{ $p->confirmed_at->setTimezone($tz)->format('d/m/Y H:i') }}</div>
                                        @if (! empty($reverseAction) && ! $p->isReversal() && ! $p->reversedBy)
                                            <div class="mt-1">{{ $reverseAction(['payment' => $p->id]) }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        @php($notes = $invoice->creditNotes()->with(['issuedBy', 'reverses', 'reversedBy', 'partnerCredit', 'lines'])->get())
        @php($cnActions = $creditNoteActions ?? [])
        @if ($notes->isNotEmpty())
        <x-filament::section :heading="__('billing.credit_notes')">
            <div class="overflow-x-auto">
                <table class="w-full text-sm hl-rt">
                    <thead>
                        <tr class="text-start text-gray-500">
                            <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.credit_note_number') }}</th>
                            <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('partner.status') }}</th>
                            <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.credit_note_reason') }}</th>
                            <th class="text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.credit_note_total') }}</th>
                            <th class="text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.balance_after') }}</th>
                            <th style="padding:.25rem 0 .25rem 1rem">{{ __('billing.pdf') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notes as $n)
                            <tr class="border-t border-gray-100 dark:border-gray-800 align-top">
                                <td data-label="{{ __('billing.credit_note_number') }}" class="font-mono" style="padding:.5rem .75rem .5rem 0">{{ $n->label() }}
                                    @if ($n->issued_at)<div class="text-xs text-gray-500">{{ $n->issued_at->setTimezone($tz)->format('d/m/Y H:i') }} · {{ $n->issuedBy?->name }}</div>@endif
                                    @if ($n->isReversal())<div class="text-xs text-danger-600">{{ __('billing.credit_note_reverses') }} {{ $n->reverses?->number }}</div>@endif
                                    @if ($n->reversedBy)<div class="text-xs text-danger-600">{{ __('billing.credit_note_status_reversed') }} · {{ $n->reversedBy->number }}</div>@endif
                                    @if ($n->lines->isNotEmpty())<div class="text-xs text-gray-500">{{ $n->lines->pluck('booking_reference')->filter()->implode(', ') }}</div>@endif</td>
                                <td data-label="{{ __('partner.status') }}" style="padding:.5rem .75rem .5rem 0"><x-filament::badge :color="$n->isDraft() ? 'gray' : ($n->reversedBy ? 'danger' : 'success')">{{ __('billing.credit_note_status_'.($n->reversedBy ? 'reversed' : $n->status)) }}</x-filament::badge>
                                    @if ($n->partnerCredit)<div class="text-xs text-warning-600">{{ __('billing.credit') }} : {{ $fmt($n->partnerCredit->amount) }} · {{ __('billing.credit_status_'.$n->partnerCredit->displayStatus()) }}</div>@endif</td>
                                <td data-label="{{ __('billing.credit_note_reason') }}" style="padding:.5rem .75rem .5rem 0" class="hl-wide">{{ $n->reason }}</td>
                                <td data-label="{{ __('billing.credit_note_total') }}" class="text-end font-semibold {{ $n->total_ttc < 0 ? 'text-danger-600' : '' }}" style="padding:.5rem .75rem .5rem 0">{{ $fmt($n->total_ttc) }}</td>
                                <td data-label="{{ __('billing.balance_after') }}" class="text-end" style="padding:.5rem .75rem .5rem 0">{{ $n->invoice_balance_after !== null ? $fmt($n->invoice_balance_after) : '—' }}</td>
                                <td data-label="{{ __('billing.pdf') }}" style="padding:.5rem 0 .5rem 1rem" class="hl-wide">
                                    @if ($n->isDraft())
                                        @if (! empty($cnActions['issue']))<div>{{ $cnActions['issue'](['note' => $n->id]) }}</div>@endif
                                        @if (! empty($cnActions['discard']))<div class="mt-1">{{ $cnActions['discard'](['note' => $n->id]) }}</div>@endif
                                    @else
                                        @if ($n->pdf_status === 'ready' && ! empty($cnActions['pdf']))
                                            <div>{{ $cnActions['pdf'](['note' => $n->id]) }}</div>
                                            @if (! empty($cnActions['translation']))<div>{{ $cnActions['translation'](['note' => $n->id]) }}</div>@endif
                                        @else
                                            <div class="text-xs text-gray-500">{{ $n->pdf_status ? __('billing.pdf_'.$n->pdf_status) : '—' }}@if ($n->pdf_error) · <span class="text-danger-600">{{ $n->pdf_error }}</span>@endif</div>
                                        @endif
                                        @if (! empty($cnActions['reverse']) && ! $n->isReversal() && ! $n->reversedBy)
                                            <div class="mt-1">{{ $cnActions['reverse'](['note' => $n->id]) }}</div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
        @endif
    @endif

    @if ($invoice->isDraft())
        <x-filament::section :heading="__('billing.invoice_blockers')">
            @if ($blockers === [])
                <p class="text-sm text-success-600">{{ __('billing.invoice_ready') }}</p>
            @else
                <ul class="list-disc space-y-1 ps-5 text-sm">
                    @foreach ($blockers as $code)
                        <li>{{ __('billing.blocker.'.$code) }}</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    @endif

    @foreach ($invoice->sections() as $section)
        <x-filament::section :heading="$section['spa']?->name ?? '—'" :description="__('billing.subtotal_spa').' : '.$fmt($section['total'])">
            <div class="overflow-x-auto">
                <table class="w-full text-sm hl-rt">
                    <thead>
                        <tr class="text-start text-gray-500">
                            <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('booking.reference') }}</th>
                            <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.service_date') }}</th>
                            <th style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.pdf_description') }}</th>
                            <th class="text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.base') }}</th>
                            <th class="text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.rate') }}</th>
                            <th class="text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.commission') }}</th>
                            <th style="padding:.25rem 0 .25rem 1rem">{{ __('billing.origin_period') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($section['lines'] as $line)
                            <tr class="border-t border-gray-100 dark:border-gray-800">
                                <td data-label="{{ __('booking.reference') }}" class="font-mono" style="padding:.5rem .75rem .5rem 0">@if ($bookingUrl && $line->booking_id)<a class="underline" href="{{ $bookingUrl($line->booking_id) }}">{{ $line->booking_reference }}</a>@else{{ $line->booking_reference }}@endif</td>
                                <td data-label="{{ __('billing.service_date') }}" style="padding:.5rem .75rem .5rem 0">{{ $line->service_at?->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                                <td data-label="{{ __('billing.pdf_description') }}" style="padding:.5rem .75rem .5rem 0" class="hl-wide">{{ $line->description }}</td>
                                <td data-label="{{ __('billing.base') }}" class="text-end" style="padding:.5rem .75rem .5rem 0">{{ $line->base_amount !== null ? $fmt($line->base_amount) : '' }}</td>
                                <td data-label="{{ __('billing.rate') }}" class="text-end" style="padding:.5rem .75rem .5rem 0">{{ $line->commission_pct !== null ? $line->commission_pct.' %' : '' }}</td>
                                <td data-label="{{ __('billing.commission') }}" class="text-end font-semibold" style="padding:.5rem .75rem .5rem 0">{{ $fmt($line->amount) }}</td>
                                <td data-label="{{ __('billing.origin_period') }}" style="padding:.5rem 0 .5rem 1rem">{{ preg_replace('/^(\d{4})-(\d{2})$/', '$2/$1', (string) $line->origin_period) }}@if ($line->carried) · {{ __('billing.carried') }}@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endforeach

    <x-filament::section>
        <div class="space-y-1 text-end text-sm">
            <p>{{ __('billing.subtotal_ht') }} : {{ $fmt($invoice->subtotal_ht) }}</p>
            @if ($invoice->vat_mode === 'ht_plus_vat')<p>{{ __('billing.vat') }} ({{ $invoice->vat_rate }} %) : {{ $fmt($invoice->vat_amount) }}</p>
            @elseif ($invoice->vat_mode === 'ttc_included')<p>{{ __('billing.vat_included') }} ({{ $invoice->vat_rate }} %) : {{ $fmt($invoice->vat_amount) }}</p>
            @else<p class="text-gray-500">{{ __('billing.vat_none') }}</p>@endif
            <p class="text-base font-semibold">{{ __('billing.total_ttc') }} : {{ $fmt($invoice->total_ttc) }}</p>
        </div>
    </x-filament::section>
</div>
