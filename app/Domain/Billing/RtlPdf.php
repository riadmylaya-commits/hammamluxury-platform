<?php

namespace App\Domain\Billing;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Rendu PDF des documents non officiels dans une langue écrite de droite à gauche : dompdf ne lie pas les lettres
 * arabes, mPDF les compose (police XB Riyaz fournie avec mPDF, aucun téléchargement). Les factures, avoirs et reçus
 * officiels restent en français et sur dompdf.
 */
class RtlPdf
{
    public static function applies(): bool
    {
        return in_array(app()->getLocale(), config('hl.rtl_locales', []), true);
    }

    /** Montant, date ou numéro : toujours lu de gauche à droite, même dans une phrase arabe. */
    public static function ltr(string $text): string
    {
        return self::applies() ? '<span dir="ltr">'.e($text).'</span>' : e($text);
    }

    public function render(string $html, string $footer = '', string $watermark = ''): string
    {
        $dir = storage_path('framework/cache/mpdf');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $dir,
            'fontDir' => (new ConfigVariables)->getDefaults()['fontDir'],
            'fontdata' => array_intersect_key((new FontVariables)->getDefaults()['fontdata'], ['xbriyaz' => 1, 'dejavusans' => 1]),
            'default_font' => 'xbriyaz',
            // Caractères absents de la police arabe (tifinagh d'une raison sociale, par exemple) : repris dans DejaVu Sans.
            'useSubstitutions' => true,
            'backupSubsFont' => ['dejavusans'],
            'margin_top' => 16, 'margin_bottom' => 22, 'margin_left' => 14, 'margin_right' => 14, 'margin_footer' => 8,
            'shrink_tables_to_fit' => 1,
            'autoScriptToLang' => false,
            'autoLangToFont' => false,
        ]);
        $mpdf->SetDirectionality('rtl');
        if ($footer !== '') {
            $mpdf->SetHTMLFooter('<div dir="rtl" style="font-size:8.5px;color:#6b7280;border-top:1px solid #e5e7eb;padding-top:4px;text-align:center">'.e($footer).'</div>');
        }
        if ($watermark !== '') {
            $mpdf->SetWatermarkText($watermark, 0.08);
            $mpdf->showWatermarkText = true;
        }
        // Date suivie de l'heure : espace insécable, sinon l'ordre des deux nombres s'inverse dans une ligne arabe.
        $mpdf->WriteHTML(preg_replace('#(\d{2}/\d{2}/\d{4}) (\d{2}:\d{2})#', "$1\u{00A0}$2", $html));

        return $mpdf->Output('', 'S');
    }
}
