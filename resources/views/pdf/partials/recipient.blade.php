<div class="{{ \App\Domain\Billing\RtlPdf::applies() ? '' : 'box' }}">
    <div class="muted">{{ $label }}</div>
    <div style="font-weight:bold">{{ $partner['company_name'] ?? '' }}</div>
    @php($form = trim((string) ($partner['legal_form'] ?? '')))
    @if (($formLine = \App\Support\LegalName::formToPrint($partner['company_name'] ?? '', $form)) !== '')<div>{{ $formLine }}</div>@endif
    <div>{{ implode(', ', array_filter([$partner['billing_address'] ?? null, $partner['billing_city'] ?? null])) }}</div>
    <div>ICE{{ __('emails.colon') }} {{ !empty($partner['ice_not_applicable']) ? __('billing.pdf_ice_na') : ($partner['ice'] ?? '') }}</div>
    @if (!empty($partner['tax_id']))<div>{{ __('billing.pdf_tax_id') }}{{ __('emails.colon') }} {{ $partner['tax_id'] }}</div>@endif
    @if (!empty($partner['registry_number']))<div>{{ __('billing.pdf_registry') }}{{ __('emails.colon') }} {{ $partner['registry_number'] }}</div>@endif
</div>
