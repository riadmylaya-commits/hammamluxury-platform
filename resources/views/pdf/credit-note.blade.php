@php
    $fmt = fn ($v) => (app()->getLocale() === 'en' ? number_format((float) $v, 2, '.', ',') : number_format((float) $v, 2, ',', "\u{00A0}")).' '.$note->currency;
    $issuer = $note->issuer_snapshot ?? [];
    $partner = $note->partner_snapshot ?? [];
    $invoice = $note->invoice;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ $note->number }}</title>
<style>
@include('pdf.partials.style')
</style>
</head>
<body>
@include('pdf.partials.translation')
<table class="head">
    <tr>
        <td>
            @include('pdf.partials.issuer')
        </td>
        <td class="r">
            <div style="font-size:16px;font-weight:bold">{{ __($note->isReversal() ? 'billing.pdf_credit_note_reversal' : 'billing.pdf_credit_note') }} {{ $note->number }}</div>
            <div>{{ __('billing.pdf_issued_at') }}{{ __('emails.colon') }} {{ $note->issued_at->setTimezone(config('hl.timezone'))->format('d/m/Y') }}</div>
            <div>{{ __('billing.pdf_credit_note_invoice') }}{{ __('emails.colon') }} <strong>{{ $invoice?->number }}</strong>@if ($invoice?->issued_at) ({{ $invoice->issued_at->setTimezone(config('hl.timezone'))->format('d/m/Y') }})@endif</div>
            @if ($note->isReversal())<div>{{ __('billing.pdf_credit_note_reverses', ['number' => $note->reverses?->number]) }}</div>@endif
        </td>
    </tr>
    <tr>
        <td></td>
        <td>
            @include('pdf.partials.recipient', ['label' => __('billing.pdf_billed_to')])
        </td>
    </tr>
</table>

<div class="box" style="margin-bottom:12px"><span class="muted">{{ __('billing.credit_note_reason') }}{{ __('emails.colon') }}</span> {{ $note->reason }}</div>

@if ($note->lines->isNotEmpty())
<table class="lines">
    <thead>
        <tr>
            <th>{{ __('booking.reference') }}</th>
            <th>{{ __('billing.spa') }}</th>
            <th>{{ __('billing.pdf_description') }}</th>
            <th class="r">{{ __('billing.credit_note_credited') }}</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($note->lines as $line)
        <tr>
            <td>{{ $line->booking_reference }}</td>
            <td>{{ $line->spa?->name ?? '—' }}</td>
            <td>{{ \App\Domain\Billing\InvoicePdf::lineDescription($line->entry_type, $line->description) }}</td>
            <td class="r">{{ $fmt($line->amount) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<table class="totals" style="width:45%;margin:14px 0 0 auto">
    <tr><td>{{ __('billing.subtotal_ht') }}</td><td class="r">{{ $fmt($note->subtotal_ht) }}</td></tr>
    @if ($note->vat_mode === 'ht_plus_vat')
        <tr><td>{{ __('billing.vat') }} ({{ \App\Domain\Billing\InvoicePdf::pct($note->vat_rate) }})</td><td class="r">{{ $fmt($note->vat_amount) }}</td></tr>
    @elseif ($note->vat_mode === 'ttc_included')
        <tr><td>{{ __('billing.vat_included') }} ({{ \App\Domain\Billing\InvoicePdf::pct($note->vat_rate) }})</td><td class="r">{{ $fmt($note->vat_amount) }}</td></tr>
    @else
        <tr><td colspan="2" class="muted">{{ __('billing.vat_none') }}</td></tr>
    @endif
    <tr class="grand"><td>{{ __('billing.credit_note_total') }}</td><td class="r">{{ $fmt($note->total_ttc) }}</td></tr>
</table>

<div class="box" style="margin-top:14px">
    <div>{{ __('billing.pdf_credit_note_balance', ['number' => $invoice?->number, 'balance' => $fmt($note->invoice_balance_after)]) }}</div>
    <div class="muted">{{ __('billing.pdf_credit_note_note') }}</div>
</div>

@include('pdf.partials.footer', ['number' => $note->number])
</body>
</html>
