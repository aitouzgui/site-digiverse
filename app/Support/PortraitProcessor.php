<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Portraits des anciens Bâtonniers (repris de digiveille-vote).
 *
 * Un portrait d'archive arrive souvent numérisé à plusieurs dizaines de mégapixels.
 * On écrit donc, sur le disque public :
 *  - l'image bornée à {@see MAX_EDGE} px (JPEG, qualité 85), sans recadrage ;
 *  - une vignette de {@see THUMB_EDGE} px pour les listes.
 * Le réencodage supprime au passage les métadonnées du fichier envoyé.
 */
class PortraitProcessor
{
    public const MAX_EDGE = 1800;

    public const THUMB_EDGE = 420;

    public const THUMB_DIRECTORY = 'thumbs';

    /** Enregistre le portrait traité dans $directory et retourne son chemin. */
    public static function store(UploadedFile $file, string $directory): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image) {
            throw new RuntimeException('Image illisible.');
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
        $disk = Storage::disk('public');

        $bounded = self::scale($image, self::MAX_EDGE);
        $disk->put($path, self::encode($bounded ?? $image, 85));
        if ($bounded) {
            imagedestroy($bounded);
        }

        $thumb = self::scale($image, self::THUMB_EDGE);
        $disk->put(self::thumbPathFor($path), self::encode($thumb ?? $image, 80));
        if ($thumb) {
            imagedestroy($thumb);
        }
        imagedestroy($image);

        return $path;
    }

    public static function thumbPathFor(string $path): string
    {
        $directory = trim(dirname($path), '.');
        $directory = $directory === '' ? '' : $directory.'/';

        return $directory.self::THUMB_DIRECTORY.'/'.basename($path);
    }

    private static function scale(\GdImage $image, int $edge): ?\GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);
        if ($longest <= $edge) {
            return null;
        }
        $ratio = $edge / $longest;

        return imagescale($image, (int) round($width * $ratio), (int) round($height * $ratio), IMG_BICUBIC) ?: null;
    }

    /** JPEG sur fond sombre : un PNG transparent est aplati. */
    private static function encode(\GdImage $image, int $quality): string
    {
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 12, 14, 20));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imageinterlace($canvas, true);

        ob_start();
        imagejpeg($canvas, null, $quality);
        imagedestroy($canvas);

        return (string) ob_get_clean();
    }
}
