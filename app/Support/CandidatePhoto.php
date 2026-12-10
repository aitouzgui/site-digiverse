<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Photo de candidat publiée sur l'accueil.
 *
 * L'image envoyée n'est jamais servie telle quelle : elle est redressée (orientation EXIF),
 * recadrée au format portrait 4:5 puis réencodée. Le réencodage supprime toutes les
 * métadonnées (appareil, date, position GPS de la prise de vue) et ramène un fichier de
 * plusieurs Mo à quelques dizaines de Ko.
 */
class CandidatePhoto
{
    public const WIDTH = 800;
    public const HEIGHT = 1000;

    /** Enregistre la photo traitée sur le disque public et retourne son chemin. */
    public static function store(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw new RuntimeException('Image illisible.');
        }

        $source = self::orient($source, $file->getRealPath());
        $portrait = self::cover($source, self::WIDTH, self::HEIGHT);
        imagedestroy($source);

        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($portrait, null, 82);
            $extension = 'webp';
        } else {
            imageinterlace($portrait, true);
            imagejpeg($portrait, null, 85);
            $extension = 'jpg';
        }
        $bytes = (string) ob_get_clean();
        imagedestroy($portrait);

        $path = 'candidates/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /** Applique l'orientation EXIF (photos de téléphone), avant que le réencodage ne l'efface. */
    private static function orient(\GdImage $image, string $path): \GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        imagedestroy($image);

        return $rotated;
    }

    /**
     * Recadrage « cover » au format demandé. Verticalement, la découpe est placée au
     * cinquième supérieur plutôt qu'au centre : sur un portrait, c'est là qu'est le visage.
     */
    private static function cover(\GdImage $source, int $width, int $height): \GdImage
    {
        $sw = imagesx($source);
        $sh = imagesy($source);
        $ratio = $width / $height;

        if ($sw / $sh > $ratio) {        // trop large : on rogne les côtés
            $cropH = $sh;
            $cropW = (int) round($sh * $ratio);
            $x = (int) round(($sw - $cropW) / 2);
            $y = 0;
        } else {                          // trop haute : on rogne surtout le bas
            $cropW = $sw;
            $cropH = (int) round($sw / $ratio);
            $x = 0;
            $y = (int) round(($sh - $cropH) * 0.2);
        }

        // Pas d'agrandissement : une petite photo garde sa taille (au format 4:5).
        $scale = min(1, $width / $cropW);
        $outW = max(1, (int) round($cropW * $scale));
        $outH = max(1, (int) round($cropH * $scale));

        $target = imagecreatetruecolor($outW, $outH);
        imagefill($target, 0, 0, imagecolorallocate($target, 11, 10, 18)); // fond des cartes (transparence)
        imagecopyresampled($target, $source, 0, 0, $x, $y, $outW, $outH, $cropW, $cropH);

        return $target;
    }
}
