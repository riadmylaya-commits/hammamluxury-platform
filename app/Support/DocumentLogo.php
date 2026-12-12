<?php

namespace App\Support;

/** Logo officiel des documents PDF (factures, avoirs, reçus), intégré au fichier ; sans logo déposé, le nom commercial est écrit en toutes lettres. */
final class DocumentLogo
{
    public const PATH = 'img/logo-hammamluxury.png';

    public static function dataUri(): ?string
    {
        $file = public_path(self::PATH);
        if (! is_file($file)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($file));
    }
}
