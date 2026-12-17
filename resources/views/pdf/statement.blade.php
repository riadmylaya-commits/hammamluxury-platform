@php
    $rtl = \App\Domain\Billing\RtlPdf::applies();
    $end = $rtl ? 'left' : 'right';
    $en = app()->getLocale() === 'en';
    $fmt = fn ($v) => ($en ? number_format((float) $v, 2, '.', ',') : number_format((float) $v, 2, ',', "\u{00A0}")).' '.$currency;
    $tz = config('hl.timezone');
    $month = fn (string $ym) => preg_replace('/^(\d{4})-(\d{2})$/', '$2/$1', $ym);
    $number = __('billing.statement_title').' '.$month($statement->periodKey());
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"@if ($rtl) dir="rtl"@endif>
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
<style>
@include('pdf.partials.style')
.banner { border: 1px solid #7c2d12; color: #7c2d12; font-weight: bold; text-align: center; padding: 5px; margin-bottom: 12px; }
@if ($rtl)
    body { font-family: xbriyaz, dejavusans; font-size: 11px; }
    .lines th { text-align: right; font-size: 10px; }
    .r { text-align: left; }
    .foot, .wm { display: none; }
    img { height: 62px; }
@endif
</style>
</head>
<body{!! $rtl ? ' dir="rtl"' : '' !!}>
<div class="banner">{{ __('billing.statement_pdf_banner') }}</div>
<table class="head">
    <tr>
        <td>
            @include('pdf.partials.issuer')
        </td>
        <td style="text-align:{{ $end }}">
            <div class="doc-title">{{ __('billing.statement_pdf_title') }}</div>
            <div>{{ __('billing.statement_pdf_period') }}{{ __('emails.colon') }} <strong>{{ ucfirst($statement->period->locale(app()->getLocale())->translatedFormat('F Y')) }}</strong></div>
            <div>{{ __('billing.statement_pdf_date') }}{{ __('emails.colon') }} {{ $now->setTimezone($tz)->format('d/m/Y H:i') }}</div>
        </td>
    </tr>
    <tr>
        <td></td>
        <td>
            @include('pdf.partials.recipient', ['label' => __('billing.statement_pdf_for')])
        </td>
    </tr>
</table>

<div class="box muted" style="margin-bottom:12px">
    {{ $statement->closed ? __('billing.period_closed', ['date' => $statement->acquiredUntil->format('d/m/Y')]) : __('billing.period_running', ['date' => $statement->acquiredUntil->format('d/m/Y H:i')]) }}
    @if ($statement->disputeUntil)
        · {{ $statement->disputeWindowOpen($now) ? __('billing.dispute_window_open', ['date' => $statement->disputeUntil->format('d/m/Y')]) : __('billing.dispute_window_closed', ['date' => $statement->disputeUntil->format('d/m/Y')]) }}
    @endif
</div>

@if ($statement->spas === [])
    <p>{{ __('billing.statement_empty') }}</p>
@else
<table class="lines">
    <thead>
        <tr>
            <th>{{ __('booking.reference') }}</th>
            <th>{{ __('billing.service_date') }}</th>
            <th>{{ __('partner.status') }}</th>
            <th class="r">{{ __('billing.base') }}</th>
            <th class="r">{{ __('billing.rate') }}</th>
            <th class="r">{{ __('billing.commission') }}</th>
            <th>{{ __('billing.origin_period') }}</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($statement->spas as $section)
        <tr class="section"><td colspan="7">{{ $section['spa']?->name ?? '—' }}</td></tr>
        @foreach ($section['lines'] as $line)
            <tr>
                <td>{{ $line['reference'] }}</td>
                <td>{{ $line['service_at']?->setTimezone($tz)->format('d/m/Y H:i') ?? '—' }}</td>
                <td>{{ $line['status'] ? (__('ui.status')[$line['status']] ?? $line['status']) : '—' }}</td>
                <td class="r">{!! $line['base'] !== null ? \App\Domain\Billing\RtlPdf::ltr($fmt($line['base'])) : '—' !!}</td>
                <td class="r">{{ $line['rate'] !== null ? \App\Domain\Billing\InvoicePdf::pct($line['rate']) : '—' }}</td>
                <td class="r">{!! \App\Domain\Billing\RtlPdf::ltr($fmt($line['amount'])) !!}@if (count($line['entries']) > 1)<br><span class="muted">{{ __('billing.with_corrections', ['n' => count($line['entries']) - 1]) }}</span>@endif</td>
                <td>{{ $month($line['origin_period']) }}@if ($line['carried']) <span class="muted">({{ __('billing.carried_over') }})</span>@endif</td>
            </tr>
        @endforeach
        <tr class="section"><td colspan="5" class="r">{{ __('billing.statement_pdf_spa_subtotal') }}</td><td class="r">{!! \App\Domain\Billing\RtlPdf::ltr($fmt($section['total'])) !!}</td><td></td></tr>
    @endforeach
    </tbody>
</table>

<table class="totals" style="width:55%;margin:14px 0 0 {{ $rtl ? '0' : 'auto' }}">
    <tr class="grand"><td>{{ __('billing.total_billable') }}</td><td class="r">{!! \App\Domain\Billing\RtlPdf::ltr($fmt($statement->total)) !!}</td></tr>
@php($vt = app(\App\Domain\Billing\InvoiceDrafter::class)->totals((float) $statement->total))
    <tr><td colspan="2" class="muted">{{ $vt['vat_mode'] === 'ht_plus_vat' && $vt['vat_rate'] !== null ? __('billing.total_help_vat', ['rate' => rtrim(rtrim(number_format($vt['vat_rate'], 2, app()->getLocale() === 'en' ? '.' : ',', ''), '0'), ',.'), 'vat' => $fmt($vt['vat_amount']), 'ttc' => $fmt($vt['total_ttc'])]) : ($vt['vat_mode'] === 'none' ? __('billing.total_help_no_vat') : __('billing.total_help')) }}</td></tr>
</table>
@endif

@if ($statement->excluded !== [])
<div style="margin-top:16px;font-weight:bold">{{ __('billing.excluded_title') }}</div>
<div class="muted" style="margin-bottom:4px">{{ __('billing.excluded_help') }}</div>
<table class="lines">
    <thead>
        <tr>
            <th>{{ __('booking.reference') }}</th>
            <th>{{ __('billing.spa') }}</th>
            <th>{{ __('billing.service_date') }}</th>
            <th class="r">{{ __('billing.commission') }}</th>
            <th>{{ __('billing.statement_pdf_exclusion') }}</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($statement->excluded as $line)
        <tr>
            <td>{{ $line['reference'] }}</td>
            <td>{{ $line['spa_name'] ?? '—' }}</td>
            <td>{{ $line['service_at']?->setTimezone($tz)->format('d/m/Y') ?? '—' }}</td>
            <td class="r">{!! \App\Domain\Billing\RtlPdf::ltr($fmt($line['amount'])) !!}</td>
            <td>{{ __('billing.exclusion_'.$line['exclusion']) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<div class="foot">HammamLuxury · {{ $number }} · {{ __('billing.statement_pdf_footer') }}</div>
</body>
</html>
