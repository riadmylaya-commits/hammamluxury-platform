<?php

namespace App\Support;

/**
 * Identité juridique de l'éditeur pour les pages légales : valeurs du .env (config hl.legal) échappées, ou repère
 * « [à compléter] » tant que l'information manque. Les champs facultatifs (capital, patente, téléphone, CNDP) restent
 * vides s'ils ne s'appliquent pas.
 */
final class LegalIdentity
{
    public const REQUIRED = ['company_name', 'legal_form', 'rc_city', 'rc_number', 'ice', 'tax_id', 'address', 'publication_director', 'email'];

    public const OPTIONAL = ['capital', 'patente', 'phone', 'cndp'];

    private const LABELS = [
        'company_name' => ['dénomination sociale', 'company name', 'denominación social', 'التسمية الاجتماعية'],
        'legal_form' => ['forme juridique', 'legal form', 'forma jurídica', 'الشكل القانوني'],
        'rc_city' => ['ville du RC', 'trade register city', 'ciudad del Registro Mercantil', 'مدينة السجل التجاري'],
        'rc_number' => ['n° RC', 'RC no.', 'n.º de Registro Mercantil', 'رقم السجل التجاري'],
        'ice' => ['n° ICE', 'ICE no.', 'n.º ICE', 'رقم ICE'],
        'tax_id' => ['identifiant fiscal', 'tax ID', 'identificador fiscal', 'التعريف الضريبي'],
        'address' => ['adresse du siège', 'registered office address', 'dirección del domicilio social', 'عنوان المقر الاجتماعي'],
        'publication_director' => ['responsable de la publication', 'person responsible for publication', 'responsable de la publicación', 'مدير النشر'],
        'email' => ['e-mail de contact', 'contact e-mail', 'correo electrónico de contacto', 'بريد الاتصال الإلكتروني'],
        'court_city' => ['ville du siège', 'city of the registered office', 'ciudad del domicilio social', 'مدينة المقر الاجتماعي'],
    ];

    /** @return array<string, mixed> */
    public static function values(): array
    {
        $cfg = (array) config('hl.legal', []);
        $locale = array_search(app()->getLocale(), ['fr', 'en', 'es', 'ar'], true) ?: 0;
        $todo = [' à compléter', ' to be completed', ' por completar', ' — يُستكمل لاحقًا'][$locale];
        $out = ['incomplete' => false];

        foreach (self::REQUIRED as $key) {
            $value = trim((string) ($cfg[$key] ?? ''));
            if ($value === '' && $key === 'publication_director') {
                // Sans nom renseigné : la fonction, comme sur la vitrine (aucun nom de personne affiché).
                $value = ['le gérant de la société', 'the company\'s manager', 'el gerente de la sociedad', 'مسيّر الشركة'][$locale];
            }
            if ($value === '') {
                $out['incomplete'] = true;
                $value = '<em>['.self::LABELS[$key][$locale].$todo.']</em>';
            } else {
                $value = e($value);
            }
            $out[$key] = $value;
        }

        foreach (self::OPTIONAL as $key) {
            $value = trim((string) ($cfg[$key] ?? ''));
            $out[$key] = $value === '' ? '' : e($value);
        }

        $court = trim((string) ($cfg['court_city'] ?? ''));
        $out['court_city'] = $court !== '' ? e($court) : $out['rc_city'];

        $years = max(1, (int) ($cfg['retention_years'] ?? 5));
        $out['retention'] = [
            $years.' ans à compter de la date de la prestation',
            $years.' years from the date of the service',
            $years.' años a partir de la fecha del servicio',
            $years.' سنوات ابتداءً من تاريخ الخدمة',
        ][$locale];

        return $out;
    }
}
