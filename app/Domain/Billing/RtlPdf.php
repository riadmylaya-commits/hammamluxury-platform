<?php

namespace App\Domain\Billing;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Rendu PDF des documents non officiels dans une langue écrite de droite à gauche : dompdf ne lie pas les lettres
 * arabes, mPDF les compose (police Almarai, licence OFL, fournie dans resources/fonts ;
 * Noto Sans Arabic n'est pas lue par mPDF 8.3). Les factures, avoirs et reçus
 * officiels restent en français et sur dompdf.
 */
class RtlPdf
{
    /** Almarai, licence SIL Open Font License 1.1 (resources/fonts/Almarai-OFL.txt). */
    public const FONT = 'almarai';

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
        // Signes de vocalisation retirés : ils désordonnent le texte copié ou extrait du PDF, et l'arabe courant s'en passe.
        [$html, $footer, $watermark] = preg_replace('/[\x{064B}-\x{0652}]/u', '', [$html, $footer, $watermark]);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $dir,
            'fontDir' => array_merge([resource_path('fonts')], (new ConfigVariables)->getDefaults()['fontDir']),
            'fontdata' => array_intersect_key((new FontVariables)->getDefaults()['fontdata'], ['dejavusans' => 1]) + [
                self::FONT => ['R' => 'Almarai-Regular.ttf', 'B' => 'Almarai-Bold.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => self::FONT,
            // Caractères absents de la police arabe (tifinagh d'une raison sociale, par exemple) : repris dans DejaVu Sans.
            'useSubstitutions' => true,
            'backupSubsFont' => ['dejavusans'],
            'margin_top' => 16, 'margin_bottom' => 22, 'margin_left' => 14, 'margin_right' => 14, 'margin_footer' => 8,
            'shrink_tables_to_fit' => 1,
            'autoScriptToLang' => true,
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
        $html = preg_replace('#(\d{2}/\d{2}/\d{4}) (\d{2}:\d{2})#', "$1\u{00A0}$2", $html);
        $mpdf->WriteHTML($html);

        return $this->copyableArabic($mpdf->Output('', 'S'));
    }

    /**
     * mPDF déclare chaque lettre arabe sous sa forme de présentation (initiale, médiane, finale) : le texte copié ou
     * extrait du PDF est alors illisible pour une recherche. La table de correspondance du PDF est réécrite pour
     * rendre les lettres de base ; le dessin des pages ne change pas.
     */
    private function copyableArabic(string $pdf): string
    {
        $identity = "1 beginbfrange\n<0000> <FFFF> <0000>\nendbfrange\n";
        $xref = strrpos($pdf, "\nxref\n");
        if (! class_exists(\Normalizer::class) || $xref === false) {
            return $pdf;
        }

        // Formes de présentation Unicode, puis variantes sans code Unicode d'Almarai (table établie à partir des deux fichiers de police).
        $letters = [];
        foreach ([[0xFB50, 0xFDFF], [0xFE70, 0xFEFC]] as [$from, $to]) {
            for ($code = $from; $code <= $to; $code++) {
                $letters[$code] = trim(\Normalizer::normalize(mb_chr($code, 'UTF-8'), \Normalizer::FORM_KC), ' ');
            }
        }
        foreach (json_decode((string) file_get_contents(resource_path('pdf/almarai-pua.json')), true) ?: [] as $code => $text) {
            $letters[hexdec($code)] = $text;
        }
        $map = "4 beginbfrange\n<0000> <DFFF> <0000>\n<F900> <FB4F> <F900>\n<FE00> <FE6F> <FE00>\n<FEFD> <FFFF> <FEFD>\nendbfrange\n";
        foreach (array_chunk(array_filter($letters, fn ($text) => $text !== ''), 100, true) as $chunk) {
            $map .= count($chunk)." beginbfchar\n";
            foreach ($chunk as $code => $text) {
                // Ligature (lam-alif…) : lettres écrites dans l'ordre visuel, car les lecteurs PDF courants (Chrome, MuPDF) retournent ensuite la ligne entière.
                $text = implode('', array_reverse(mb_str_split($text)));
                $map .= sprintf("<%04X> <%s>\n", $code, strtoupper(bin2hex(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8'))));
            }
            $map .= "endbfchar\n";
        }

        $shifts = [];
        $body = preg_replace_callback(
            '#(<<[^<>]*?/Length )(\d+)([^<>]*?>>\s*stream\n)(.*?)(\nendstream)#s',
            function (array $m) use ($identity, $map, &$shifts) {
                $compressed = str_contains($m[1].$m[3], '/FlateDecode');
                $plain = $compressed ? @gzuncompress($m[4]) : $m[4];
                if (! is_string($plain) || ! str_contains($plain, $identity)) {
                    return $m[0];
                }
                $plain = str_replace($identity, $map, $plain);
                $stream = $compressed ? gzcompress($plain) : $plain;
                $new = $m[1].strlen($stream).$m[3].$stream.$m[5];
                $shifts[] = [$m[0], strlen($new) - strlen($m[0])];

                return $new;
            },
            substr($pdf, 0, $xref)
        );
        if ($body === null || $shifts === []) {
            return $pdf;
        }

        // Les objets placés après une table réécrite ont changé d'adresse : la table des adresses est recalculée.
        $moved = [];
        $offset = 0;
        foreach ($shifts as [$original, $delta]) {
            $offset = strpos($pdf, $original, $offset);
            $moved[] = [$offset, $delta];
            $offset += strlen($original);
        }
        $shift = fn (int $at) => $at + array_sum(array_map(fn ($m) => $at > $m[0] ? $m[1] : 0, $moved));
        $tail = preg_replace_callback('#^(\d{10}) (\d{5}) n#m', fn ($m) => sprintf('%010d %s n', $shift((int) $m[1]), $m[2]), substr($pdf, $xref));
        $tail = preg_replace_callback('#startxref\n(\d+)#', fn ($m) => "startxref\n".$shift((int) $m[1]), $tail);

        return $body.$tail;
    }
}
