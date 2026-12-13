<?php

namespace App\Filament\Admin\Resources\InvoiceResource\Pages;

use App\Domain\Billing\InvoiceIssuer;
use App\Filament\Admin\Resources\BookingResource;
use App\Filament\Admin\Resources\InvoiceResource;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected static string $view = 'filament.admin.resources.invoice-view';

    public function getTitle(): string
    {
        /** @var Invoice $i */
        $i = $this->record;

        return __('billing.invoice').' · '.$i->label().' · '.$i->partner->company_name;
    }

    protected function getHeaderActions(): array
    {
        return InvoiceResource::invoiceActions(Actions\Action::class);
    }

    /** @return list<string> */
    public function blockers(): array
    {
        /** @var Invoice $i */
        $i = $this->record;

        return $i->isDraft() ? app(InvoiceIssuer::class)->blockers($i) : [];
    }

    public function reversePaymentAction(): Actions\Action
    {
        return InvoiceResource::reversePaymentAction(Actions\Action::class);
    }

    public function receiptAction(): Actions\Action
    {
        return InvoiceResource::receiptAction(fn (int $id) => InvoicePayment::where('invoice_id', $this->record->id)->find($id), Actions\Action::class);
    }

    public function receiptTranslationAction(): Actions\Action
    {
        return InvoiceResource::receiptTranslationAction(fn (int $id) => InvoicePayment::where('invoice_id', $this->record->id)->find($id), Actions\Action::class);
    }

    public function creditNoteTranslationAction(): Actions\Action
    {
        return InvoiceResource::creditNoteTranslationAction(fn (int $id) => CreditNote::where('invoice_id', $this->record->id)->find($id), Actions\Action::class);
    }

    public function issueCreditNoteAction(): Actions\Action
    {
        return InvoiceResource::issueCreditNoteAction(Actions\Action::class);
    }

    public function discardCreditNoteAction(): Actions\Action
    {
        return InvoiceResource::discardCreditNoteAction(Actions\Action::class);
    }

    public function reverseCreditNoteAction(): Actions\Action
    {
        return InvoiceResource::reverseCreditNoteAction(Actions\Action::class);
    }

    public function creditNotePdfAction(): Actions\Action
    {
        return InvoiceResource::creditNotePdfAction(fn (int $id) => CreditNote::where('invoice_id', $this->record->id)->find($id), Actions\Action::class);
    }

    public function bookingUrl(int $id): string
    {
        return BookingResource::getUrl('view', ['record' => $id]);
    }
}
