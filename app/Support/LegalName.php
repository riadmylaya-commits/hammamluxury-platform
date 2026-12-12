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
}
