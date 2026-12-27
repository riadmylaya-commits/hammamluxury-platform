<?php

namespace App\Domain\Media;

use App\Models\Spa;
use App\Models\SpaPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Photos d'établissement : vérification stricte (type réel, taille, dimensions),
 * puis ré-encodage JPEG redimensionné (métadonnées EXIF supprimées, aucun fichier d'origine conservé).
 */
final class PhotoProcessor
{
    public const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public const MAX_BYTES = 12 * 1024 * 1024;

    public const MIN_WIDTH = 800;

    public const MIN_HEIGHT = 600;

    public const MAX_EDGE = 1600;

    // Compressed bytes alone do not bound the memory required by GD to decode an image.
    public const MAX_INPUT_EDGE = 8000;

    public const MAX_INPUT_PIXELS = 16_000_000;

    public const QUALITY = 82;

    /** @return list<string> règles Laravel côté formulaire */
    public static function rules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.(self::MAX_BYTES / 1024), 'dimensions:min_width='.self::MIN_WIDTH.',min_height='.self::MIN_HEIGHT.',max_width='.self::MAX_INPUT_EDGE.',max_height='.self::MAX_INPUT_EDGE];
    }

    /** Enregistre la version traitée sur le disque public et retourne son chemin relatif. */
    public static function store(UploadedFile $file, string $directory = 'spas', ?string $disk = null): string
    {
        $image = self::process($file->getRealPath());
        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
        Storage::disk($disk ?? SpaPhoto::DISK)->put($path, $image);

        return $path;
    }

    /** Public form uploads are bound to a verified spa before their paths reach Livewire state. */
    public static function storeForSpa(UploadedFile $file, Spa $spa): string
    {
        PhotoPathPolicy::assertCanManage($spa);
        $path = self::store($file, 'spas/'.$spa->id);

        try {
            DB::table('spa_photo_uploads')->insert([
                'spa_id' => $spa->id,
                'uploader_id' => auth()->id(),
                'path' => $path,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk(SpaPhoto::DISK)->delete($path);
            throw $exception;
        }

        return $path;
    }

    public const VARIANT_QUALITY = 80;

    /**
     * Copie réduite en WebP d'une photographie déjà enregistrée, gardée dans un dossier régénérable (hors sauvegardes).
     * Retourne son chemin, ou null quand l'original doit être servi tel quel (déjà assez petit, illisible, WebP indisponible).
     */
    public static function variant(string $disk, string $path, int $width): ?string
    {
        if (! function_exists('imagewebp')) {
            return null;
        }
        $bytes = Storage::disk($disk)->get($path);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }
        $file = storage_path('framework/cache/photos/'.$width.'/'.sha1($disk.'|'.$path.'|'.sha1($bytes)).'.webp');
        if (is_file($file)) {
            return $file;
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || $info[0] <= $width || $info[0] > self::MAX_INPUT_EDGE || $info[1] > self::MAX_INPUT_EDGE) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }
        $dst = imagescale($src, $width, -1, IMG_BICUBIC);
        imagedestroy($src);
        if (! $dst) {
            return null;
        }
        @mkdir(dirname($file), 0775, true);
        // Écriture puis renommage : une lecture simultanée ne voit jamais un fichier incomplet.
        $tmp = $file.'.'.bin2hex(random_bytes(4));
        $ok = imagewebp($dst, $tmp, self::VARIANT_QUALITY) && rename($tmp, $file);
        imagedestroy($dst);
        if (! $ok) {
            @unlink($tmp);

            return null;
        }

        return $file;
    }

    /** Retourne le JPEG traité (binaire). Lève InvalidArgumentException si le fichier n'est pas une image acceptable. */
    public static function process(string $realPath): string
    {
        if (! is_file($realPath) || filesize($realPath) > self::MAX_BYTES) {
            throw new InvalidArgumentException(__('partner.photo_too_large'));
        }
        $info = @getimagesize($realPath);
        if (! $info || ! in_array($info['mime'], self::MIMES, true)) {
            throw new InvalidArgumentException(__('partner.photo_bad_type'));
        }
        [$w, $h] = $info;
        if ($w < self::MIN_WIDTH || $h < self::MIN_HEIGHT) {
            throw new InvalidArgumentException(__('partner.photo_too_small', ['w' => self::MIN_WIDTH, 'h' => self::MIN_HEIGHT]));
        }
        if ($w > self::MAX_INPUT_EDGE || $h > self::MAX_INPUT_EDGE || $w * $h > self::MAX_INPUT_PIXELS) {
            throw new InvalidArgumentException(__('partner.photo_dimensions_too_large', ['edge' => self::MAX_INPUT_EDGE, 'pixels' => (int) (self::MAX_INPUT_PIXELS / 1_000_000)]));
        }

        $src = match ($info['mime']) {
            'image/jpeg' => imagecreatefromjpeg($realPath),
            'image/png' => imagecreatefrompng($realPath),
            'image/webp' => imagecreatefromwebp($realPath),
        };
        if (! $src) {
            throw new InvalidArgumentException(__('partner.photo_bad_type'));
        }

        if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
            $src = self::applyOrientation($src, $realPath);
            $w = imagesx($src);
            $h = imagesy($src);
        }

        $scale = min(1, self::MAX_EDGE / max($w, $h));
        $tw = max(1, (int) round($w * $scale));
        $th = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($tw, $th);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
        imagedestroy($src);

        ob_start();
        imagejpeg($dst, null, self::QUALITY);
        imagedestroy($dst);

        return (string) ob_get_clean();
    }

    private static function applyOrientation(\GdImage $img, string $path): \GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => null,
        };

        return $rotated ?: $img;
    }
}
