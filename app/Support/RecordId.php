<?php

namespace App\Support;

/** Identifiant reçu d'une requête : entier positif écrit en chiffres, sinon 0. Une liste, un texte ou un nombre signé ne désignent aucun enregistrement. */
final class RecordId
{
    public static function from(mixed $value): int
    {
        if (is_int($value)) {
            return max(0, $value);
        }

        return is_string($value) && preg_match('/^[1-9]\d{0,17}$/', $value) === 1 ? (int) $value : 0;
    }
}
