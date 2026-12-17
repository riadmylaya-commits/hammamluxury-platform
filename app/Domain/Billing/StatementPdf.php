<?php

namespace App\Domain\Billing;

use Carbon\CarbonImmutable;

/** Relevé provisoire en PDF, produit à la demande : jamais stocké, aucun numéro, aucune écriture — ce n'est pas un document comptable. */
class StatementPdf
{
    public function __construct(private readonly BillingSettings $settings, private readonly InvoiceIssuer $issuer) {}

    public function filename(Statement $statement): string
    {
        return (app()->getLocale() === 'en' ? 'provisional-statement-' : 'releve-provisoire-').$statement->periodKey().'.pdf';
    }

    public function html(Statement $statement, ?CarbonImmutable $now = null): string
    {
        return view('pdf.statement', [
            'statement' => $statement,
            'issuer' => $this->settings->issuer(),
            'partner' => $this->issuer->partnerSnapshot($statement->partner),
            'now' => $now ?? CarbonImmutable::now(config('hl.timezone')),
            'currency' => config('hl.currency'),
        ])->render();
    }

    public function render(Statement $statement, ?CarbonImmutable $now = null): string
    {
        return InvoicePdf::inLocale(InvoicePdf::documentLocale(), fn () => InvoicePdf::renderUnofficial($this->html($statement, $now), 'HammamLuxury · '.__('billing.statement_pdf_footer')));
    }
}
