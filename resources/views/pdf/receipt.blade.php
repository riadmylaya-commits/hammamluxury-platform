@php
    $fmt = fn ($v) => (app()->getLocale() === 'en' ? number_format((float) $v, 2, '.', ',') : number_format((float) $v, 2, ',', "\u{00A0}")).' '.$payment->currency;
    $issuer = $invoice->issuer_snapshot ?? [];
    $partner = $invoice->partner_snapshot ?? [];
    $tz = config('hl.timezone');
    $summary ??= app(\App\Domain\Billing\ReceiptPdf::class)->summary($payment);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ $payment->receipt_number }}</title>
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
        <td style="text-align:right">
            <div class="muted">{{ __('billing.receipt') }}</div>
            <div style="font-size:14px;font-weight:bold">{{ $payment->receipt_number }}</div>
            <div class="muted">{{ __('billing.receipt_date') }}{{ __('emails.colon') }} {{ $payment->confirmed_at->setTimezone($tz)->format('d/m/Y H:i') }}</div>
        </td>
    </tr>
</table>
@include('pdf.partials.recipient', ['label' => __('billing.receipt_received_from')])
<table class="kv" style="margin-top:12px">
    <tr><td>{{ __('billing.amount_received') }}</td><td class="amount">{{ $fmt($payment->amount) }}</td></tr>
    <tr><td>{{ __('billing.method') }}</td><td>{{ __('billing.method_'.$payment->method) }}</td></tr>
    <tr><td>{{ __('billing.paid_on') }}</td><td>{{ $payment->paid_on->format('d/m/Y') }}</td></tr>
    <tr><td>{{ __('billing.invoice') }}</td><td>{{ $invoice->number }} — {{ ucfirst(\Carbon\CarbonImmutable::createFromFormat('Y-m-d', $invoice->period.'-01')->locale(app()->getLocale())->translatedFormat('F Y')) }}</td></tr>
    @if ($payment->reference)<tr><td>{{ __('billing.reference') }}</td><td>{{ $payment->reference }}</td></tr>@endif
    <tr><td>{{ __('billing.confirmed_by') }}</td><td>{{ __('billing.receipt_confirmed_by_admin') }}</td></tr>
</table>
<table class="kv" style="margin-top:12px">
    <tr><td colspan="2" style="font-weight:bold;color:#1f2937">{{ __('billing.receipt_summary') }}</td></tr>
    <tr><td>{{ __('billing.sum_initial') }}</td><td class="r">{{ $fmt($invoice->total_ttc) }}</td></tr>
    @if (abs($summary['credit_notes']) >= 0.005)<tr><td>{{ __('billing.receipt_credit_notes') }}</td><td class="r">{{ $fmt(-$summary['credit_notes']) }}</td></tr>@endif
    <tr><td>{{ __('billing.receipt_net_due') }}</td><td class="r">{{ $fmt($summary['net']) }}</td></tr>
    @if (abs($summary['previous']) >= 0.005)<tr><td>{{ __('billing.receipt_previous_payments') }}</td><td class="r">{{ $fmt(-$summary['previous']) }}</td></tr>@endif
    <tr><td>{{ __('billing.receipt_this_payment') }}</td><td class="r">{{ $fmt(-$payment->amount) }}</td></tr>
    <tr><td style="font-weight:bold;color:#1f2937">{{ __('billing.balance_after') }}</td><td class="r" style="font-weight:bold">{{ $fmt($payment->balance_after) }}</td></tr>
    @if ($summary['excess'] >= 0.005)<tr><td>{{ __('billing.sum_overpayment') }}</td><td class="r">{{ $fmt($summary['excess']) }}</td></tr>@endif
</table>
<p class="muted" style="margin-top:14px">{{ __($payment->isCash() ? 'billing.receipt_legal' : 'billing.receipt_legal_transfer') }}</p>
@include('pdf.partials.footer', ['number' => $payment->receipt_number])
</body>
</html>
