@php
    $logo = \App\Support\DocumentLogo::dataUri();
    $legalName = trim((string) ($issuer['company_name'] ?? ''));
    $isTradeName = $legalName === '' || mb_strtolower(str_replace(' ', '', $legalName)) === 'hammamluxury';
@endphp
<div class="brand">@if ($logo)<img src="{{ $logo }}" alt="HammamLuxury">@else HammamLuxury @endif</div>
@php($form = trim((string) ($issuer['legal_form'] ?? '')))
<div style="font-weight:bold">{{ trim(($isTradeName ? '' : $legalName).' '.(\App\Support\LegalName::includesForm($legalName, $form) ? '' : $form)) }}</div>
<div>{!! nl2br(e($issuer['address'] ?? '')) !!}</div>
@if (!empty($issuer['ice']))<div>ICE{{ __('emails.colon') }} {{ $issuer['ice'] }}</div>@endif
@if (!empty($issuer['tax_id']))<div>{{ __('billing.pdf_tax_id') }}{{ __('emails.colon') }} {{ $issuer['tax_id'] }}</div>@endif
@if (!empty($issuer['registry_number']))<div>{{ __('billing.pdf_registry') }}{{ __('emails.colon') }} {{ $issuer['registry_number'] }}</div>@endif
