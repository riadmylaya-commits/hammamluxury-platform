@php
    $fmt = fn ($v) => (app()->getLocale() === 'en' ? number_format((float) $v, 2, '.', ',') : number_format((float) $v, 2, ',', "\u{00A0}")).' '.$invoice->currency;
    $issuer = $invoice->issuer_snapshot ?? [];
    $partner = $invoice->partner_snapshot ?? [];
    $period = \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $invoice->period.'-01')->locale(app()->getLocale());
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ $invoice->number }}</title>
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
            <div style="font-size:16px;font-weight:bold">{{ __('billing.pdf_invoice') }} {{ $invoice->number }}</div>
            <div>{{ __('billing.pdf_issued_at') }}{{ __('emails.colon') }} {{ $invoice->issued_at->setTimezone(config('hl.timezone'))->format('d/m/Y') }}</div>
            <div>{{ __('billing.pdf_due_at') }}{{ __('emails.colon') }} <strong>{{ $invoice->due_at->format('d/m/Y') }}</strong></div>
            <div>{{ __('billing.pdf_period') }}{{ __('emails.colon') }} {{ ucfirst($period->translatedFormat('F Y')) }}</div>
        </td>
    </tr>
    <tr>
        <td></td>
        <td>
            @include('pdf.partials.recipient', ['label' => __('billing.pdf_billed_to')])
        </td>
    </tr>
</table>

<table class="lines">
    <thead>
        <tr>
            <th>{{ __('booking.reference') }}</th>
            <th>{{ __('billing.service_date') }}</th>
            <th>{{ __('billing.pdf_description') }}</th>
            <th class="r">{{ __('billing.base') }}</th>
            <th class="r">{{ __('billing.rate') }}</th>
            <th class="r">{{ __('billing.commission') }}</th>
            <th>{{ __('billing.origin_period') }}</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($sections as $section)
        <tr class="section"><td colspan="7">{{ $section['spa']?->name ?? '—' }}</td></tr>
        @foreach ($section['lines'] as $line)
            <tr>
                <td>{{ $line->booking_reference }}</td>
                <td>{{ $line->service_at?->setTimezone(config('hl.timezone'))->format('d/m/Y H:i') }}</td>
                <td>{{ \App\Domain\Billing\InvoicePdf::lineDescription($line->entry_type, $line->description) }}</td>
                <td class="r">{{ $line->base_amount !== null ? $fmt($line->base_amount) : '' }}</td>
                <td class="r">{{ $line->commission_pct !== null ? \App\Domain\Billing\InvoicePdf::pct($line->commission_pct) : '' }}</td>
                <td class="r">{{ $fmt($line->amount) }}</td>
                <td>{{ preg_replace('/^(\d{4})-(\d{2})$/', '$2/$1', (string) $line->origin_period) }}@if ($line->carried) · {{ __('billing.carried') }}@endif</td>
            </tr>
        @endforeach
        <tr class="section"><td colspan="5" class="r">{{ __('billing.subtotal_spa') }}</td><td class="r">{{ $fmt($section['total']) }}</td><td></td></tr>
    @endforeach
    </tbody>
</table>

<table class="totals" style="width:45%;margin:14px 0 0 auto">
    <tr><td>{{ __('billing.subtotal_ht') }}</td><td class="r">{{ $fmt($invoice->subtotal_ht) }}</td></tr>
    @if ($invoice->vat_mode === 'ht_plus_vat')
        <tr><td>{{ __('billing.vat') }} ({{ \App\Domain\Billing\InvoicePdf::pct($invoice->vat_rate) }})</td><td class="r">{{ $fmt($invoice->vat_amount) }}</td></tr>
    @elseif ($invoice->vat_mode === 'ttc_included')
        <tr><td>{{ __('billing.vat_included') }} ({{ \App\Domain\Billing\InvoicePdf::pct($invoice->vat_rate) }})</td><td class="r">{{ $fmt($invoice->vat_amount) }}</td></tr>
    @else
        <tr><td colspan="2" class="muted">{{ __('billing.vat_none') }}</td></tr>
    @endif
    <tr class="grand"><td>{{ __('billing.total_ttc') }}</td><td class="r">{{ $fmt($invoice->total_ttc) }}</td></tr>
</table>

<div class="box" style="margin-top:14px">
    <div style="font-weight:bold">{{ __('billing.pdf_payment') }}</div>
    <div>{{ __('billing.pdf_payment_terms', ['days' => (int) $invoice->issued_at->startOfDay()->diffInDays($invoice->due_at->startOfDay()), 'date' => $invoice->due_at->format('d/m/Y')]) }}</div>
    @if (!empty($issuer['bank_account']))<div>{{ __('billing.pdf_bank') }}{{ __('emails.colon') }} {{ $issuer['bank_account'] }}</div>@endif
    <div class="muted">{{ __('billing.pdf_cash_note') }}</div>
</div>

@include('pdf.partials.footer', ['number' => $invoice->number])
</body>
</html>
