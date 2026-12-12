<div class="box">
    <div class="muted">{{ $label }}</div>
    <div style="font-weight:bold">{{ $partner['company_name'] ?? '' }}</div>
    @php($form = trim((string) ($partner['legal_form'] ?? '')))
    @if ($form !== '' && ! str_contains(mb_strtolower((string) ($partner['company_name'] ?? '')), mb_strtolower($form)))<div>{{ $form }}</div>@endif
    <div>{{ implode(', ', array_filter([$partner['billing_address'] ?? null, $partner['billing_city'] ?? null])) }}</div>
    <div>ICE : {{ !empty($partner['ice_not_applicable']) ? __('billing.pdf_ice_na') : ($partner['ice'] ?? '') }}</div>
    @if (!empty($partner['tax_id']))<div>{{ __('billing.pdf_tax_id') }} : {{ $partner['tax_id'] }}</div>@endif
    @if (!empty($partner['registry_number']))<div>{{ __('billing.pdf_registry') }} : {{ $partner['registry_number'] }}</div>@endif
</div>
