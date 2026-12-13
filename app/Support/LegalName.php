<?php

namespace App\Support;

final class LegalName
{
    /** Vrai si la forme juridique figure déjà, en mot entier, dans la dénomination (« Hammam Démo SARL »), pas en simple fragment (« Sahara Spa » / SA). */
    public static function includesForm(?string $name, ?string $form): bool
    {
        $form = trim((string) $form);

        return $form !== '' && preg_match('/(?<![\p{L}\p{N}])'.preg_quote($form, '/').'(?![\p{L}\p{N}])/iu', (string) $name) === 1;
    }

    /**
     * Partie de la forme juridique à imprimer après la dénomination : rien si elle y figure déjà, et sans répéter les mots
     * par lesquels la dénomination se termine (« Recette SARL » + « SARL AU » → « AU », jamais « SARL SARL AU »).
     */
    public static function formToPrint(?string $name, ?string $form): string
    {
        $form = trim((string) $form);
        if ($form === '' || self::includesForm($name, $form)) {
            return '';
        }
        $words = preg_split('/\s+/u', $form);
        $tail = preg_split('/\s+/u', trim((string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', (string) $name)));
        for ($n = min(count($words), count($tail)); $n > 0; $n--) {
            if (mb_strtolower(implode(' ', array_slice($tail, -$n))) === mb_strtolower(implode(' ', array_slice($words, 0, $n)))) {
                return implode(' ', array_slice($words, $n));
            }
        }

        return $form;
    }
}
