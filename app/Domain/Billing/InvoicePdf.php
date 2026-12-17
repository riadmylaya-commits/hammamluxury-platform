<?php

namespace App\Domain\Billing;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * PDF d'une facture émise : rendu dompdf, stockage sur le disque privé `local` (hors public), empreinte SHA-256 enregistrée et
 * revérifiée à chaque téléchargement. Jamais régénéré une fois prêt.
 */
class InvoicePdf
{
    public const DISK = 'local';

    public function path(Invoice $invoice): string
    {
        return 'invoices/'.$invoice->issued_at->format('Y').'/'.$invoice->number.'.pdf';
    }

    /** Langue officielle des documents comptables archivés, quelle que soit la langue de la session qui déclenche la génération. */
    public const OFFICIAL_LOCALE = 'fr';

    public function render(Invoice $invoice): string
    {
        $invoice->loadMissing(['lines.spa', 'partner']);

        return self::inLocale(self::OFFICIAL_LOCALE, fn () => Pdf::loadView('pdf.invoice', ['invoice' => $invoice, 'sections' => $invoice->sections()])->setPaper('a4')->output());
    }

    /** Traduction anglaise de courtoisie : mêmes numéro, dates et montants, bandeau « traduction » ; jamais stockée ni numérotée. */
    public function renderTranslation(Invoice $invoice): string
    {
        $invoice->loadMissing(['lines.spa', 'partner']);

        return self::inLocale('en', fn () => Pdf::loadView('pdf.invoice', ['invoice' => $invoice, 'sections' => $invoice->sections(), 'translationOf' => $invoice->number])->setPaper('a4')->output());
    }

    public static function translationFilename(string $number): string
    {
        return $number.'-EN-translation.pdf';
    }

    /**
     * Libellé d'une ligne dans la langue du rendu : le texte figé à la création est reconnu parmi les libellés connus
     * (toutes langues, tous statuts, ancienne formulation comprise) ; un texte non reconnu est rendu tel quel.
     */
    public static function lineDescription(?string $entryType, ?string $stored): string
    {
        $stored = (string) $stored;
        foreach (['billing.line_'.$entryType, 'billing.line_'.$entryType.'_legacy'] as $key) {
            foreach (config('hl.locales') as $locale) {
                foreach ([null, ...array_keys((array) __('booking.status', [], $locale))] as $status) {
                    $params = fn (string $l) => ['status' => $status === null ? '' : __('booking.status.'.$status, [], $l)];
                    if (__($key, $params($locale), $locale) === $stored) {
                        return __($key, $params(app()->getLocale()));
                    }
                }
            }
        }

        return $stored;
    }

    /** Pourcentage dans la langue du rendu : « 20 % » en français, « 20% » en anglais ; décimales seulement si utiles. */
    public static function pct(float|int|string|null $value): string
    {
        $en = app()->getLocale() === 'en';
        $n = number_format((float) $value, 2, $en ? '.' : ',', '');
        $n = rtrim(rtrim($n, '0'), '.,');

        return $n.($en || RtlPdf::applies() ? '%' : ' %');
    }

    /** @template T @param callable(): T $render @return T */
    /**
     * Langue d'un PDF non officiel (relevé provisoire, spécimen) : celle de l'utilisateur, sauf pour une langue écrite
     * de droite à gauche, que le moteur PDF ne sait pas composer (lettres non liées) — le document sort alors en français.
     */
    public static function documentLocale(): string
    {
        return app()->getLocale();
    }

    /** Document non officiel (relevé, spécimen) : mPDF pour une langue de droite à gauche, dompdf sinon. */
    public static function renderUnofficial(string $html, string $footer = '', string $watermark = ''): string
    {
        return RtlPdf::applies() ? app(RtlPdf::class)->render($html, $footer, $watermark) : Pdf::loadHTML($html)->setPaper('a4')->output();
    }

    public static function inLocale(string $locale, callable $render): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
            return $render();
        } finally {
            app()->setLocale($previous);
        }
    }

    /** Génère et stocke le PDF ; retourne le chemin. Idempotent : un PDF déjà prêt et intact n'est pas réécrit. */
    public function generate(Invoice $invoice): string
    {
        if (! $invoice->isIssued()) {
            throw new InvoiceException('not_issued');
        }
        if ($invoice->pdf_status === Invoice::PDF_READY && $this->verify($invoice)) {
            return $invoice->pdf_path;
        }
        $bytes = $this->render($invoice);
        if (! str_starts_with($bytes, '%PDF')) {
            throw new InvoiceException('pdf_render_failed');
        }
        $path = $this->path($invoice);
        $disk = Storage::disk(self::DISK);
        if ($disk->put($path, $bytes, ['visibility' => 'private']) !== true
            || ! $disk->fileExists($path)
            || ! hash_equals(hash('sha256', $bytes), $this->sha256($path))) {
            throw new InvoiceException('pdf_write_failed');
        }

        return $path;
    }

    /** Le fichier existe et son empreinte correspond à celle enregistrée à la génération. */
    public function verify(Invoice $invoice): bool
    {
        $disk = Storage::disk(self::DISK);
        try {
            if (! $invoice->pdf_path || ! $invoice->pdf_sha256 || ! $disk->fileExists($invoice->pdf_path) || $disk->size($invoice->pdf_path) === 0) {
                return false;
            }

            return hash_equals($invoice->pdf_sha256, $this->sha256($invoice->pdf_path));
        } catch (Throwable) {
            return false;
        }
    }

    public function sha256(string $path): string
    {
        return hash('sha256', (string) Storage::disk(self::DISK)->get($path));
    }
}
