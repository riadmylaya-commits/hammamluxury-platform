<?php

namespace App\Domain\Billing;

use App\Models\InvoicePayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Reçu d'espèces numéroté : même discipline que la facture (disque privé, empreinte SHA-256 vérifiée, jamais régénéré une fois prêt). */
class ReceiptPdf
{
    public const DISK = InvoicePdf::DISK;

    public function path(InvoicePayment $payment): string
    {
        return 'receipts/'.$payment->paid_on->format('Y').'/'.$payment->receipt_number.'.pdf';
    }

    public function render(InvoicePayment $payment): string
    {
        $payment->loadMissing(['invoice.partner', 'confirmedBy']);

        return InvoicePdf::inLocale(InvoicePdf::OFFICIAL_LOCALE, fn () => Pdf::loadView('pdf.receipt', ['payment' => $payment, 'invoice' => $payment->invoice, 'summary' => $this->summary($payment)])->setPaper('a4')->output());
    }

    /** Traduction anglaise de courtoisie : mêmes numéro, dates et montants ; jamais stockée ni numérotée. */
    public function renderTranslation(InvoicePayment $payment): string
    {
        $payment->loadMissing(['invoice.partner', 'confirmedBy']);

        return InvoicePdf::inLocale('en', fn () => Pdf::loadView('pdf.receipt', ['payment' => $payment, 'invoice' => $payment->invoice, 'summary' => $this->summary($payment),
            'translationOf' => $payment->receipt_number])->setPaper('a4')->output());
    }

    /**
     * Situation de la facture à l'instant du règlement : avoirs déjà émis, net dû, règlements antérieurs, trop-perçu éventuel.
     * Ne dépend que d'éléments antérieurs au règlement et du solde figé : un reçu généré plus tard donne le même résultat.
     *
     * @return array{credit_notes: float, net: float, previous: float, excess: float}
     */
    public function summary(InvoicePayment $payment): array
    {
        $invoice = $payment->invoice;
        $previous = round((float) $invoice->payments()->where('id', '<', $payment->id)->sum('amount'), 2);
        $paid = $previous + (float) $payment->amount;
        $issued = fn (string $op): float => round((float) $invoice->creditNotes()->issued()->where('issued_at', $op, $payment->confirmed_at)->sum('total_ttc'), 2);
        // Solde figé non nul : les avoirs antérieurs s'en déduisent exactement. Facture soldée : avoirs émis avant le règlement ;
        // ceux de la même seconde ne comptent que si le règlement ne solde pas la facture sans eux.
        if ((float) $payment->balance_after > 0) {
            $credits = round((float) $invoice->total_ttc - $paid - (float) $payment->balance_after, 2);
        } else {
            $credits = $issued('<');
            if (round((float) $invoice->total_ttc - $credits - $paid, 2) > 0) {
                $credits = $issued('<=');
            }
        }
        $net = round((float) $invoice->total_ttc - $credits, 2);

        return ['credit_notes' => $credits, 'net' => $net, 'previous' => $previous,
            'excess' => round(max(0, $paid - $net), 2)];
    }

    /** @throws PaymentException */
    public function generate(InvoicePayment $payment): string
    {
        if ($payment->receipt_number === null || $payment->isReversal()) {
            throw new PaymentException('receipt_not_applicable');
        }
        if ($payment->receipt_status === InvoicePayment::RECEIPT_READY && $this->verify($payment)) {
            return $payment->receipt_path;
        }
        $bytes = $this->render($payment);
        if (! str_starts_with($bytes, '%PDF')) {
            throw new PaymentException('receipt_render_failed');
        }
        $path = $this->path($payment);
        $disk = Storage::disk(self::DISK);
        if ($disk->put($path, $bytes, ['visibility' => 'private']) !== true
            || ! $disk->fileExists($path)
            || ! hash_equals(hash('sha256', $bytes), $this->sha256($path))) {
            throw new PaymentException('receipt_write_failed');
        }

        return $path;
    }

    public function verify(InvoicePayment $payment): bool
    {
        $disk = Storage::disk(self::DISK);
        try {
            if (! $payment->receipt_path || ! $payment->receipt_sha256 || ! $disk->fileExists($payment->receipt_path) || $disk->size($payment->receipt_path) === 0) {
                return false;
            }

            return hash_equals($payment->receipt_sha256, $this->sha256($payment->receipt_path));
        } catch (Throwable) {
            return false;
        }
    }

    public function sha256(string $path): string
    {
        return hash('sha256', (string) Storage::disk(self::DISK)->get($path));
    }
}
