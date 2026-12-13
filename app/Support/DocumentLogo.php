<?php

namespace App\Support;

/**
 * Logo officiel HammamLuxury. Tant qu'un fichier n'est pas déposé dans `public/img/`, chaque emplacement garde le nom
 * commercial écrit en toutes lettres : déposer les fichiers suffit, sans autre modification.
 *
 * - `logo-hammamluxury.png` : PNG transparent pour fond clair (documents PDF, e-mails) ;
 * - `logo-hammamluxury.svg` : fond clair (site, espace partenaire, Admin) ;
 * - `logo-hammamluxury-dark.svg` : fond foncé (bandeau d'accueil, mode sombre) ;
 * - `favicon.svg` : icône du navigateur (sinon `favicon.ico`) ; `apple-touch-icon.png` : écran d'accueil du téléphone ;
 * - `partage-hammamluxury.png` : image de partage sur les réseaux sociaux (1200 × 630).
 */
final class DocumentLogo
{
    public const PATH = 'img/logo-hammamluxury.png';

    public const SVG = 'img/logo-hammamluxury.svg';

    public const SVG_DARK = 'img/logo-hammamluxury-dark.svg';

    public const FAVICON = 'img/favicon.svg';

    public const TOUCH_ICON = 'img/apple-touch-icon.png';

    public const SHARE = 'img/partage-hammamluxury.png';

    public static function dataUri(): ?string
    {
        $file = public_path(self::PATH);
        if (! is_file($file)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($file));
    }

    /** URL publique du fichier s'il est déposé (avec empreinte de date pour le cache), sinon null. */
    public static function url(string $path): ?string
    {
        $file = public_path($path);

        return is_file($file) ? asset($path).'?v='.filemtime($file) : null;
    }

    /** Logo des écrans : SVG, à défaut PNG ; version « fond foncé » si elle existe. */
    public static function screen(bool $dark = false): ?string
    {
        return ($dark ? self::url(self::SVG_DARK) : null) ?? self::url(self::SVG) ?? self::url(self::PATH);
    }
}
