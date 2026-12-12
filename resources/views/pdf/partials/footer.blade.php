@php($legalName = trim(($issuer['company_name'] ?? '').' '.(\App\Support\LegalName::includesForm($issuer['company_name'] ?? '', $issuer['legal_form'] ?? '') ? '' : ($issuer['legal_form'] ?? ''))))
<div class="foot">HammamLuxury @if ($legalName !== '')— {{ $legalName }} @endif· {{ $number }} · {{ __('billing.pdf_footer') }}</div>
