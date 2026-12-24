<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Candidat présenté dans la rubrique « Candidats » de l'accueil.
 * Les noms affichés dans la langue de la page ; l'autre écriture en sous-titre.
 */
class Candidate extends Model
{
    /** Catégories, dans l'ordre d'affichage. La couleur sert de repère (pastille, halo, numéro). */
    public const CATEGORIES = [
        'batonnier' => ['label' => 'Bâtonnier',          'title' => 'Les candidats au bâtonnat',            'color' => 'var(--color-signal)'],
        'conseil'   => ['label' => 'Conseil de l’Ordre', 'title' => 'Les candidats au Conseil de l’Ordre', 'color' => '#9B4DCA'],
    ];

    /** Listes d'une catégorie : générale, puis liste des femmes (affichée en rose). */
    public const LISTS = [
        'general' => 'Liste générale',
        'women'   => 'Liste des femmes',
    ];

    protected $fillable = [
        'category', 'council_category_id', 'matricule', 'registered_at', 'list', 'ballot_order', 'name_fr', 'name_ar', 'photo_path',
        'bar_since', 'slogan_fr', 'slogan_ar', 'is_published', 'votes', 'is_elected',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'ballot_order' => 'integer',
            'bar_since'    => 'integer',
            'registered_at' => 'date',
            'votes'        => 'integer',
            'is_elected'   => 'boolean',
            'council_category_id' => 'integer',
        ];
    }

    public function councilCategory(): BelongsTo
    {
        return $this->belongsTo(CouncilCategory::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Recherche de l'admin : nom (français ou arabe), matricule ou numéro d'ordre exact. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        // « % » et « _ » tapés par l'admin sont cherchés tels quels, pas comme jokers.
        // « ! » sert de caractère d'échappement : même syntaxe sous MySQL et SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(fn (Builder $q) => $q
            ->whereRaw("name_fr like ? escape '!'", [$like])
            ->orWhereRaw("name_ar like ? escape '!'", [$like])
            ->orWhereRaw("matricule like ? escape '!'", [$like])
            ->when(ctype_digit($term), fn (Builder $q) => $q->orWhere('ballot_order', (int) $term)));
    }

    public function scopeInBallotOrder(Builder $query): Builder
    {
        return $query->orderBy('ballot_order')->orderBy('name_fr');
    }

    /**
     * Candidats publiés de la catégorie affichée sur l'accueil, en « decks » : un seul pour le
     * bâtonnier, un par catégorie du Conseil (dans l'ordre des catégories). Chaque deck porte
     * ses listes (générale avant femmes), dans l'ordre du bulletin. Les decks vides sont omis.
     *
     * @return Collection<int, array{key: string, label: string, color: string, seats: ?string, lists: Collection<string, Collection<int, Candidate>>}>
     */
    public static function grouped(): Collection
    {
        return self::decks(static::published()->where('category', self::activeCategory())->inBallotOrder()->with('councilCategory')->get());
    }

    /**
     * Répartit des candidats d'une même catégorie (bâtonnier ou Conseil) en decks.
     * $ranked : listes classées par voix décroissantes (résultats), sinon ordre du bulletin.
     * Un candidat du Conseil sans catégorie (saisi avant leur création) reste visible,
     * dans un deck « Conseil de l'Ordre » placé en dernier.
     */
    public static function decks(Collection $candidates, bool $ranked = false): Collection
    {
        $category = self::activeCategory();
        $meta = self::CATEGORIES[$category];
        $lists = fn (Collection $group) => collect(array_keys(self::LISTS))
            ->mapWithKeys(fn ($list) => [$list => $group->where('list', $list)
                ->sort($ranked
                    ? fn (self $a, self $b) => ($b->votes ?? -1) <=> ($a->votes ?? -1) ?: self::tieBreak($a, $b)
                    : fn (self $a, self $b) => [$a->ballot_order, $a->name_fr] <=> [$b->ballot_order, $b->name_fr])->values()])
            ->filter(fn ($group) => $group->isNotEmpty());

        if ($category !== 'conseil') {
            // Le bâtonnier : un seul élu.
            return collect([['key' => $category, 'label' => __($meta['label']), 'color' => $meta['color'], 'seats' => null,
                'seats_count' => 1, 'women_seats' => 0, 'lists' => $lists($candidates)]])
                ->filter(fn ($deck) => $deck['lists']->isNotEmpty())->values();
        }

        $decks = CouncilCategory::ordered()->get()->map(fn (CouncilCategory $cat, int $i) => [
            'key'   => 'cat-'.$cat->id,
            'label' => $cat->displayName(),
            'color' => CouncilCategory::COLORS[$i % count(CouncilCategory::COLORS)],
            'seats' => $cat->seatsSummary(),
            'seats_count' => $cat->seats,
            'women_seats' => (int) $cat->women_seats,
            'lists' => $lists($candidates->where('council_category_id', $cat->id)),
        ]);
        $decks->push(['key' => 'conseil', 'label' => __($meta['label']), 'color' => $meta['color'], 'seats' => null, 'seats_count' => null, 'women_seats' => 0,
            'lists' => $lists($candidates->whereNull('council_category_id'))]);

        return $decks->filter(fn ($deck) => $deck['lists']->isNotEmpty())->values();
    }

    /** Catégorie présentée sur l'accueil (bâtonnier OU membres du Conseil), choisie dans le back office. */
    public static function activeCategory(): string
    {
        $category = Setting::get('candidates_category', 'batonnier');

        return array_key_exists($category, self::CATEGORIES) ? $category : 'batonnier';
    }

    /**
     * Suivi du dépouillement (décompte personnel des voix d'UN candidat) : proposé pour le
     * bâtonnier seulement. Les membres du Conseil sont élus à plusieurs, par catégories.
     */
    public static function voteCounterAvailable(): bool
    {
        return self::sectionEnabled() && self::activeCategory() === 'batonnier';
    }

    /** Présentations proposées aux visiteurs (le visiteur peut changer ; son choix est mémorisé). */
    public const VIEWS = ['slider' => 'Défilement', '3d' => 'Carrousel 3D'];

    /** Présentation affichée à l'arrivée, choisie dans le back office. */
    public static function defaultView(): string
    {
        $view = Setting::get('candidates_view', 'slider');

        return array_key_exists($view, self::VIEWS) ? $view : 'slider';
    }

    /** Rubrique activée dans le back office (par défaut : oui). */
    public static function sectionEnabled(): bool
    {
        return Setting::get('candidates_section_enabled', '1') === '1';
    }

    /** Scrutin terminé : la date est renseignée et passée (la rubrique reste visible le jour même). */
    public static function electionIsOver(): bool
    {
        $date = Setting::get('candidates_election_date');

        return $date !== null && now()->startOfDay()->gt(\Illuminate\Support\Carbon::parse($date)->startOfDay());
    }

    /**
     * Rubrique affichée sur l'accueil : activée, scrutin pas encore passé, et au moins
     * un candidat publié dans la catégorie choisie. Masquée automatiquement dès le
     * lendemain du scrutin, sans intervention.
     */
    public static function sectionVisible(): bool
    {
        // Comme le blog : une rubrique facultative ne doit jamais faire tomber l'accueil.
        return rescue(fn () => self::sectionEnabled() && ! self::electionIsOver() && static::published()->where('category', self::activeCategory())->exists(), false, report: false);
    }

    /**
     * Résultats publiés dans le back-office. Ils remplacent alors la présentation des
     * candidats en tête de l'accueil, quelle que soit la date (le soir même du scrutin).
     */
    public static function resultsPublished(): bool
    {
        return Setting::get('candidates_results_published', '0') === '1';
    }

    /**
     * Les voix de chaque candidat publié de la catégorie affichée sont saisies.
     * La publication est un réglage unique : sans ce contrôle, changer de catégorie après
     * avoir publié afficherait l'autre catégorie à « 0 voix », comme un résultat officiel.
     */
    public static function resultsComplete(): bool
    {
        $query = static::published()->where('category', self::activeCategory());

        return (clone $query)->exists() && ! (clone $query)->whereNull('votes')->exists();
    }

    public static function resultsVisible(): bool
    {
        return rescue(fn () => self::sectionEnabled() && self::resultsPublished() && self::resultsComplete(), false, report: false);
    }

    /**
     * Après le scrutin, tant que des résultats complets ne sont pas publiés (ou que la
     * catégorie affichée n'a pas ses voix), l'accueil annonce le dépouillement.
     */
    public static function resultsPending(): bool
    {
        return rescue(fn () => self::sectionEnabled() && ! self::resultsVisible()
            && (self::electionIsOver() || self::resultsPublished())
            && static::published()->where('category', self::activeCategory())->exists(), false, report: false);
    }

    /** Ce que l'accueil affiche en tête : 'results', 'pending', 'candidates' ou null. */
    public static function homepageMode(): ?string
    {
        return match (true) {
            self::resultsVisible()  => 'results',
            self::resultsPending()  => 'pending',
            self::sectionVisible()  => 'candidates',
            default                 => null,
        };
    }

    /**
     * Résultats de la catégorie choisie, en decks (une catégorie du Conseil = un classement),
     * chaque liste classée par voix décroissantes (à égalité : ordre du bulletin).
     */
    public static function results(): Collection
    {
        return self::decks(static::published()->where('category', self::activeCategory())->with('councilCategory')->get(), ranked: true);
    }

    /**
     * Écarts entre les élus cochés et les sièges de chaque catégorie de la catégorie affichée :
     * [« Catégorie 1 : 7 élus cochés pour 9 sièges », …]. Vide si tout concorde (ou sièges non précisés).
     * Une catégorie n'est contrôlée qu'une fois ses voix toutes saisies ou un élu coché : pendant le
     * dépouillement, on enregistre les voix au fil de l'eau, et une alerte permanente finirait ignorée.
     * Sièges réservés : comptés sur la liste des femmes (une élue de la liste générale n'y entre pas).
     *
     * @return list<string>
     */
    public static function electedMismatches(): array
    {
        $warnings = [];
        foreach (self::results() as $deck) {
            $all = $deck['lists']->flatten();
            $elected = $all->where('is_elected', true);
            if ($elected->isEmpty() && $all->contains(fn ($c) => $c->votes === null)) {
                continue;
            }
            if ($deck['seats_count'] && $elected->count() !== $deck['seats_count']) {
                $warnings[] = "{$deck['label']} : {$elected->count()} élu(s) coché(s) pour {$deck['seats_count']} siège(s).";
            }
            $women = $elected->where('list', 'women')->count();
            if ($deck['women_seats'] && $women < $deck['women_seats']) {
                $warnings[] = "{$deck['label']} : {$women} élue(s) de la liste des femmes pour {$deck['women_seats']} siège(s) réservé(s).";
            }
        }

        return $warnings;
    }

    /** Nom dans la langue de la page (repli sur le français). */
    public function displayName(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' && $this->name_ar ? $this->name_ar : $this->name_fr;
    }

    /** Nom dans l'autre écriture, s'il est renseigné et différent. */
    public function otherName(?string $locale = null): ?string
    {
        $other = ($locale ?? app()->getLocale()) === 'ar' ? $this->name_fr : $this->name_ar;

        return $other && $other !== $this->displayName($locale) ? $other : null;
    }

    public function slogan(?string $locale = null): ?string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? ($this->slogan_ar ?: $this->slogan_fr) : ($this->slogan_fr ?: $this->slogan_ar);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Libellé court pour le journal : « Catégorie 1 · n°3 Nom (matricule 02007) ». */
    public function journalLabel(): string
    {
        return ($this->councilCategory ? $this->councilCategory->name_fr.' · ' : '')
            ."n°{$this->ballot_order} {$this->name_fr}".($this->matricule ? " (matricule {$this->matricule})" : '');
    }

    /**
     * Champs modifiés, avant/après, pour le journal (à appeler avant save()) :
     * ['Nom' => ['Ancien', 'Nouveau'], …]. Valeurs mises en forme pour être lues telles quelles.
     *
     * @return array<string, array{0: ?string, 1: ?string}>
     */
    public function journalChanges(): array
    {
        $labels = [
            'category' => 'Élection', 'council_category_id' => 'Catégorie', 'list' => 'Liste', 'ballot_order' => 'N°',
            'matricule' => 'Matricule', 'registered_at' => 'Date d’enregistrement', 'name_fr' => 'Nom', 'name_ar' => 'Nom en arabe',
            'slogan_fr' => 'Devise', 'slogan_ar' => 'Devise en arabe', 'photo_path' => 'Photo', 'is_published' => 'Publié',
        ];
        $format = fn (string $field, mixed $value): ?string => match (true) {
            $value === null || $value === '' => null,
            $field === 'council_category_id' => CouncilCategory::find($value)?->name_fr ?? "#{$value}",
            $field === 'list' => self::LISTS[$value] ?? $value,
            $field === 'category' => self::CATEGORIES[$value]['label'] ?? $value,
            $field === 'registered_at' => \Illuminate\Support\Carbon::parse($value)->format('d/m/Y'),
            $field === 'is_published' => $value ? 'oui' : 'non',
            $field === 'photo_path' => 'photo',
            default => (string) $value,
        };
        $changes = [];
        foreach (array_keys($this->getDirty()) as $field) {
            if (isset($labels[$field])) {
                $before = $this->exists ? $format($field, $this->getRawOriginal($field)) : null;
                $after = $format($field, $this->getAttributes()[$field] ?? null);
                if ($before !== $after) {
                    $changes[$labels[$field]] = [$before, $after];
                }
            }
        }

        return $changes;
    }

    /**
     * Départage à égalité de voix, comme digiveille-vote (TieBreak) : inscription au Barreau
     * la plus ancienne, puis plus petit matricule (partie numérique), puis ordre du bulletin.
     * Une date ou un matricule inconnus passent après.
     */
    public static function tieBreak(self $a, self $b): int
    {
        return [$a->seniorityKey(), $a->matriculeKey(), $a->ballot_order] <=> [$b->seniorityKey(), $b->matriculeKey(), $b->ballot_order];
    }

    /** Clé d'ancienneté : AAAAMMJJ de l'inscription, inconnue en dernier. */
    public function seniorityKey(): int
    {
        return (int) ($this->registered_at?->format('Ymd') ?? 99999999);
    }

    /** Partie numérique du matricule (« B-0207 » → 207), inconnue en dernier. */
    public function matriculeKey(): int
    {
        $digits = preg_replace('/\D+/', '', (string) $this->matricule);

        return $digits === '' ? PHP_INT_MAX : (int) $digits;
    }

    /** Année d'inscription au Barreau : celle de la date, sinon l'ancienne année saisie. */
    public function sinceYear(): ?int
    {
        return $this->registered_at?->year ?? $this->bar_since;
    }

    /** « Inscrit au barreau le 12 mars 2004 » (fiche) ; à défaut, l'année seule. */
    public function sinceLabel(): string
    {
        return match (true) {
            (bool) $this->registered_at => __('Inscrit au barreau le :date', ['date' => $this->registered_at->translatedFormat('j F Y')]),
            (bool) $this->bar_since => __('Inscrit au barreau depuis :year', ['year' => $this->bar_since]),
            default => '',
        };
    }

    public function initials(): string
    {
        return Str::of($this->name_fr)->explode(' ')->filter()->take(2)
            ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
    }

    public function isWomenList(): bool
    {
        return $this->list === 'women';
    }

    /** « Conseil de l'Ordre · Catégorie 1 » (ou « Bâtonnier »). */
    public function categoryLabel(): string
    {
        $label = __(self::CATEGORIES[$this->category]['label'] ?? $this->category);

        return $this->category === 'conseil' && $this->councilCategory ? $label.' · '.$this->councilCategory->displayName() : $label;
    }

    public function color(): string
    {
        return $this->isWomenList() ? '#F472B6' : (self::CATEGORIES[$this->category]['color'] ?? 'var(--color-signal)');
    }

    protected static function booted(): void
    {
        // Photo supprimée avec le candidat.
        static::deleted(fn (Candidate $candidate) => $candidate->photo_path && Storage::disk('public')->delete($candidate->photo_path));
    }
}
