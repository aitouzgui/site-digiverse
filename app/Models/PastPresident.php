<?php

namespace App\Models;

use App\Support\PortraitProcessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Ancien Bâtonnier : un mandat de la galerie historique du Barreau.
 *
 * La photographie vit sur le disque public (`heritage/`), bornée et accompagnée
 * d'une vignette à l'enregistrement ({@see PortraitProcessor}).
 */
class PastPresident extends Model
{
    public const PHOTO_DIRECTORY = 'heritage';

    protected $fillable = ['name_fr', 'name_ar', 'term_start', 'term_end', 'biography_fr', 'biography_ar', 'photo', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'term_start' => 'integer',
            'term_end'   => 'integer',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ];
    }

    /** Ordre de la galerie : l'ordre choisi, puis la chronologie. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('term_start')->orderBy('id');
    }

    /** Nom dans la langue demandée, l'autre langue en repli. */
    public function nameFor(string $locale): string
    {
        return $locale === 'ar'
            ? (trim((string) $this->name_ar) ?: $this->name_fr)
            : ($this->name_fr ?: (string) $this->name_ar);
    }

    /** Biographie dans la langue demandée, l'autre langue en repli. */
    public function biographyFor(string $locale): ?string
    {
        $own = trim((string) ($locale === 'ar' ? $this->biography_ar : $this->biography_fr));
        $other = trim((string) ($locale === 'ar' ? $this->biography_fr : $this->biography_ar));

        return ($own !== '' ? $own : $other) ?: null;
    }

    /** « 1984 – 1986 », « 1984 » pour un mandat d'un an, « 1984 – ? » sans fin connue. */
    public function termLabel(): string
    {
        if ($this->term_end === null) {
            return $this->term_start.' – ?';
        }

        return $this->term_end === $this->term_start
            ? (string) $this->term_start
            : $this->term_start.' – '.$this->term_end;
    }

    /** Chemin de la photo sur le disque public, ou null si le fichier a disparu. */
    public function photoPath(): ?string
    {
        $path = trim((string) $this->photo);

        return ($path !== '' && Storage::disk('public')->exists($path)) ? $path : null;
    }

    public function photoUrl(): ?string
    {
        $path = $this->photoPath();

        return $path === null ? null : asset('storage/'.$path);
    }

    /** Vignette (listes), l'original à défaut. */
    public function thumbUrl(): ?string
    {
        $path = $this->photoPath();
        if ($path === null) {
            return null;
        }
        $thumb = PortraitProcessor::thumbPathFor($path);

        return Storage::disk('public')->exists($thumb) ? asset('storage/'.$thumb) : $this->photoUrl();
    }

    /** Initiales du portrait de repli (« Maître » et particules écartés). */
    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim((string) $this->name_fr)) ?: [];
        $words = array_values(array_filter($words, fn ($w) => mb_strlen($w) > 2 && ! in_array(mb_strtolower($w), ['maître', 'maitre', 'me'], true)));
        $letters = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), $words);

        return implode('', array_slice($letters, 0, 2)) ?: mb_strtoupper(mb_substr((string) $this->name_fr, 0, 1));
    }

    /** Efface la photo et sa vignette du disque. */
    public static function deletePhotoFiles(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete([$path, PortraitProcessor::thumbPathFor($path)]);
        }
    }
}
