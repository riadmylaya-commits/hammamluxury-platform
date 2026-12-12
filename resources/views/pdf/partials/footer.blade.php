@php($legalName = trim(($issuer['company_name'] ?? '').' '.(str_contains(mb_strtolower((string) ($issuer['company_name'] ?? '')), mb_strtolower((string) ($issuer['legal_form'] ?? '?'))) ? '' : ($issuer['legal_form'] ?? ''))))
<div class="foot">HammamLuxury @if ($legalName !== '')— {{ $legalName }} @endif· {{ $number }} · {{ __('billing.pdf_footer') }}</div>
