<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie du Conseil de l'Ordre : le Conseil est élu par catégories, chacune avec
 * ses candidats (liste générale et liste des femmes) et son nombre de sièges.
 */
class CouncilCategory extends Model
{
    /** Repères de couleur des catégories, d'après leur rang (onglets, cartes) : voir Candidate::decks(). */
    public const COLORS = ['#9B4DCA', '#3B82F6', '#14B8A6', '#F59E0B', '#EF4444', '#22C55E'];

    protected $fillable = ['name_fr', 'name_ar', 'seats', 'women_seats', 'position'];

    protected function casts(): array
    {
        return ['seats' => 'integer', 'women_seats' => 'integer', 'position' => 'integer'];
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /** Nom dans la langue de la page (repli sur le français). */
    public function displayName(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' && $this->name_ar ? $this->name_ar : $this->name_fr;
    }

    /** « Nombre d'élus : 9 · dont 3 réservés aux femmes », ou null si non précisé. */
    public function seatsSummary(): ?string
    {
        if (! $this->seats) {
            return null;
        }
        $summary = __("Nombre d'élus : :seats", ['seats' => $this->seats]);

        return $this->women_seats
            ? $summary.' · '.trans_choice('dont :count réservé aux femmes|dont :count réservés aux femmes', $this->women_seats, ['count' => $this->women_seats])
            : $summary;
    }
}
