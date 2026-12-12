<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\CouncilCategory;
use App\Models\Setting;
use App\Support\CandidatePhoto;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Candidats de la rubrique « Candidats » de l'accueil (élections du Barreau de Casablanca).
 * La rubrique n'apparaît que si elle est activée ET qu'au moins un candidat est publié.
 */
class CandidateController extends Controller
{
    public function index(Request $request)
    {
        $category = array_key_exists($request->query('category'), Candidate::CATEGORIES) ? $request->query('category') : null;
        // Sous-filtre du Conseil : une catégorie (id) ou « none » (sans catégorie).
        $councilFilter = $category === 'conseil' ? $request->query('council_category') : null;
        $councilFilter = $councilFilter === 'none' || ($councilFilter && CouncilCategory::whereKey($councilFilter)->exists()) ? $councilFilter : null;
        $search = is_string($request->query('q')) ? trim($request->query('q')) : null;

        // Ordre du bulletin : bâtonnier, puis chaque catégorie du Conseil (sans catégorie en
        // dernier), liste générale avant liste des femmes, puis numéro d'ordre.
        $stageRank = array_flip(array_keys(Candidate::CATEGORIES));
        $catRank = CouncilCategory::ordered()->pluck('id')->flip();
        $listRank = array_flip(array_keys(Candidate::LISTS));
        $candidates = Candidate::query()
            ->with('councilCategory')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($councilFilter === 'none', fn ($q) => $q->whereNull('council_category_id'))
            ->when($councilFilter && $councilFilter !== 'none', fn ($q) => $q->where('council_category_id', $councilFilter))
            ->search($search)
            ->get()
            ->sortBy([
                fn ($a, $b) => ($stageRank[$a->category] ?? 99) <=> ($stageRank[$b->category] ?? 99),
                fn ($a, $b) => ($catRank[$a->council_category_id] ?? 999) <=> ($catRank[$b->council_category_id] ?? 999),
                fn ($a, $b) => ($listRank[$a->list] ?? 9) <=> ($listRank[$b->list] ?? 9),
                ['ballot_order', 'asc'], ['name_fr', 'asc'],
            ])->values();

        return view('admin.candidates.index', [
            'logs'         => CandidateResultLog::with('user')->whereIn('action', CandidateResultLog::CANDIDATE_ACTIONS)->latest('id')->limit(15)->get(),
            'candidates'   => $candidates,
            'category'     => $category,
            'councilFilter' => $councilFilter,
            'search'       => $search,
            'councilTabs'  => $category === 'conseil'
                ? CouncilCategory::ordered()->withCount('candidates')->get(['id', 'name_fr'])
                : collect(),
            'sectionOn'    => Candidate::sectionEnabled(),
            'electionDate' => Setting::get('candidates_election_date'),
            'tallyUrl'     => Setting::get('candidates_tally_url'),
            'published'    => Candidate::published()->where('category', Candidate::activeCategory())->count(),
            'activeCategory' => Candidate::activeCategory(),
            'councilCategoriesCount' => CouncilCategory::count(),
            'uncategorized' => Candidate::where('category', 'conseil')->whereNull('council_category_id')->count(),
            // Par catégorie : total et publiés (onglets et sélecteur de la catégorie affichée).
            'counts'       => Candidate::query()
                ->selectRaw('category, count(*) as total, sum(case when is_published then 1 else 0 end) as published')
                ->groupBy('category')->get()->keyBy('category'),
        ]);
    }

    public function create(Request $request)
    {
        $category = array_key_exists($request->query('category'), Candidate::CATEGORIES) ? $request->query('category') : 'conseil';
        $councilCategoryId = $category === 'conseil'
            ? (CouncilCategory::find($request->query('council_category'))?->id ?? CouncilCategory::ordered()->value('id'))
            : null;
        $next = (int) Candidate::where('category', $category)->where('council_category_id', $councilCategoryId)
            ->where('list', 'general')->max('ballot_order') + 1;

        return view('admin.candidates.form', ['candidate' => new Candidate([
            'category' => $category, 'council_category_id' => $councilCategoryId, 'list' => 'general', 'ballot_order' => $next, 'is_published' => true,
        ]), 'councilCategories' => CouncilCategory::ordered()->get(), 'nextNumbers' => $this->nextNumbers()]);
    }

    public function store(Request $request)
    {
        $candidate = new Candidate;
        $this->save($request, $candidate);

        return redirect()->route('admin.candidates.index')->with('status', 'Candidat ajouté.');
    }

    public function edit(Candidate $candidate)
    {
        return view('admin.candidates.form', ['candidate' => $candidate, 'councilCategories' => CouncilCategory::ordered()->get(), 'nextNumbers' => $this->nextNumbers($candidate)]);
    }

    public function update(Request $request, Candidate $candidate)
    {
        $this->save($request, $candidate);

        return redirect()->route('admin.candidates.index')->with('status', 'Candidat enregistré.');
    }

    public function destroy(Candidate $candidate)
    {
        if (self::lockedByResults($candidate->category)) {
            return back()->withErrors(['delete' => self::LOCKED_MESSAGE]);
        }
        $label = $candidate->load('councilCategory')->journalLabel();
        $candidate->delete();
        CandidateResultLog::record('candidate_deleted', $candidate->category, [['candidate' => $label, 'fields' => []]]);

        return redirect()->route('admin.candidates.index')->with('status', 'Candidat supprimé.');
    }

    /** Publier ou masquer plusieurs candidats d'un coup (journalisé). */
    public function bulk(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['publish', 'hide'])],
            'ids'    => ['required', 'array', 'max:500'],
            'ids.*'  => ['integer'],
        ], ['ids.required' => 'Cochez au moins un candidat.']);

        $publish = $validated['action'] === 'publish';
        $candidates = Candidate::whereIn('id', $validated['ids'])->where('is_published', ! $publish)->with('councilCategory')->get();
        if ($candidates->contains(fn (Candidate $c) => self::lockedByResults($c->category))) {
            return back()->withErrors(['bulk' => self::LOCKED_MESSAGE]);
        }
        foreach ($candidates->groupBy('category') as $category => $group) {
            Candidate::whereIn('id', $group->pluck('id'))->update(['is_published' => $publish]);
            CandidateResultLog::record($publish ? 'candidates_published' : 'candidates_hidden', $category,
                $group->map(fn (Candidate $c) => ['candidate' => $c->journalLabel(), 'fields' => []])->values()->all());
        }

        $n = $candidates->count();

        return back()->with('status', $n
            ? $n.' candidat'.($n > 1 ? 's' : '').' '.($publish ? 'publié' : 'masqué').($n > 1 ? 's' : '').'.'
            : 'Rien à changer : la sélection était déjà '.($publish ? 'publiée' : 'masquée').'.');
    }

    /** Réglages de la rubrique : affichage sur l'accueil, date du scrutin et lien de suivi du dépouillement. */
    public function settings(Request $request)
    {
        $validated = $request->validate([
            'section_enabled' => 'nullable|boolean',
            'category'        => ['required', Rule::in(array_keys(Candidate::CATEGORIES))],
            'election_date'   => 'nullable|date',
            'view'            => ['nullable', Rule::in(array_keys(Candidate::VIEWS))],
            'tally_url'       => 'nullable|url:https,http|max:500',
        ]);

        Setting::set('candidates_section_enabled', $request->boolean('section_enabled') ? '1' : '0');
        Setting::set('candidates_category', $validated['category']);
        Setting::set('candidates_election_date', $validated['election_date'] ?? null);
        Setting::set('candidates_view', $validated['view'] ?? 'slider');
        Setting::set('candidates_tally_url', $validated['tally_url'] ?? null);

        return back()->with('status', 'Réglages de la rubrique enregistrés.');
    }

    /**
     * Prochain numéro d'ordre libre de chaque liste, « catégorie|catégorie du Conseil|liste » => n :
     * la fiche le propose quand on change de catégorie ou de liste (sans le candidat modifié).
     */
    private function nextNumbers(?Candidate $except = null): array
    {
        return Candidate::query()
            ->when($except?->exists, fn ($q) => $q->whereKeyNot($except->id))
            ->selectRaw('category, council_category_id, list, max(ballot_order) as last')
            ->groupBy('category', 'council_category_id', 'list')->get()
            ->mapWithKeys(fn ($row) => ["{$row->category}|{$row->council_category_id}|{$row->list}" => (int) $row->last + 1])
            ->all();
    }

    public const LOCKED_MESSAGE = 'Les résultats de cette élection sont en ligne : retirez-les d’abord de l’accueil (écran Résultats) pour ajouter, masquer, déplacer ou supprimer un candidat, puis republiez.';

    /** Les résultats publiés portent sur cette élection (celle affichée sur l'accueil). */
    public static function lockedByResults(string $category): bool
    {
        return Candidate::resultsPublished() && $category === Candidate::activeCategory();
    }

    private function save(Request $request, Candidate $candidate): void
    {
        // Le bâtonnier est élu sur une liste unique : pas de liste des femmes.
        // Forcé AVANT la validation, pour que l'unicité du numéro porte sur la bonne liste.
        if ($request->input('category') === 'batonnier') {
            $request->merge(['list' => 'general', 'council_category_id' => null]);
        }
        $councilCategoryId = $request->input('council_category_id') ?: null;
        $request->merge(['matricule' => preg_replace('/\s+/u', '', (string) $request->input('matricule'))]);

        $validated = $request->validate([
            'category'     => ['required', Rule::in(array_keys(Candidate::CATEGORIES))],
            // Le Conseil est élu par catégories : chaque candidat du Conseil en a une.
            'council_category_id' => ['nullable', 'required_if:category,conseil', 'integer', 'exists:council_categories,id'],
            'list'         => ['required', Rule::in(array_keys(Candidate::LISTS))],
            // Un numéro d'ordre par liste (et par catégorie du Conseil) : deux candidats ne peuvent pas partager une place sur le bulletin.
            'ballot_order' => [
                'required', 'integer', 'min:1', 'max:999',
                Rule::unique('candidates')
                    ->where('category', $request->input('category'))
                    ->where(fn ($q) => $councilCategoryId ? $q->where('council_category_id', $councilCategoryId) : $q->whereNull('council_category_id'))
                    ->where('list', $request->input('list'))
                    ->ignore($candidate->id),
            ],
            // Matricule au Barreau : un seul candidat par matricule dans une même catégorie.
            'matricule'    => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\/-]+$/',
                Rule::unique('candidates')->where('category', $request->input('category'))->ignore($candidate->id),
            ],
            'name_fr'      => 'required|string|max:255',
            'name_ar'      => 'nullable|string|max:255',
            // Date d'enregistrement au Barreau : départage les égalités de voix.
            'registered_at' => 'nullable|date|after_or_equal:1950-01-01|before_or_equal:today',
            'slogan_fr'    => 'nullable|string|max:160',
            'slogan_ar'    => 'nullable|string|max:160',
            'photo'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'remove_photo' => 'nullable|boolean',
        ], [
            'name_fr.required' => 'Le nom (en lettres latines) est requis.',
            'photo.image'      => 'La photo doit être une image (JPG, PNG ou WebP).',
            'photo.max'        => 'La photo ne doit pas dépasser 3 Mo.',
            'ballot_order.unique' => 'Ce numéro d’ordre est déjà attribué à un autre candidat de cette liste.',
            'matricule.required' => 'Le matricule est requis.',
            'matricule.regex'    => 'Le matricule ne peut contenir que des chiffres, des lettres, « - » ou « / ».',
            'matricule.unique'   => 'Ce matricule est déjà attribué à un autre candidat de cette catégorie.',
            'registered_at.before_or_equal' => 'La date d’enregistrement ne peut pas être dans le futur.',
            'registered_at.after_or_equal'  => 'La date d’enregistrement doit être postérieure à 1950.',
            'council_category_id.required_if' => 'Choisissez la catégorie du Conseil.',
        ]);

        $old = $candidate->photo_path;
        if ($request->hasFile('photo')) {
            // Redimensionnée, recadrée et débarrassée de ses métadonnées (EXIF, GPS).
            try {
                $validated['photo_path'] = CandidatePhoto::store($request->file('photo'));
            } catch (\RuntimeException) {
                throw ValidationException::withMessages(['photo' => 'Cette image n’a pas pu être lue. Essayez un autre fichier JPG, PNG ou WebP.']);
            }
        } elseif ($request->boolean('remove_photo')) {
            $validated['photo_path'] = null;
        }

        $candidate->fill(collect($validated)->except(['photo', 'remove_photo'])->all());
        // L'année affichée suit la date ; sans date, l'ancienne année saisie reste.
        if ($candidate->registered_at) {
            $candidate->bar_since = $candidate->registered_at->year;
        }
        $candidate->is_published = $request->boolean('is_published');
        $creating = ! $candidate->exists;
        // Résultats en ligne : ce qui changerait le classement publié (candidat ajouté, masqué, déplacé)
        // attend qu'on les retire de l'accueil. Nom, photo ou devise restent corrigeables (et journalisés).
        $touchesResults = $creating
            ? $candidate->is_published
            : $candidate->isDirty(['category', 'council_category_id', 'list', 'is_published']);
        if ($touchesResults && (self::lockedByResults($candidate->category) || self::lockedByResults((string) $candidate->getOriginal('category')))) {
            if (($validated['photo_path'] ?? null) && $validated['photo_path'] !== $old) {
                Storage::disk('public')->delete($validated['photo_path']);
            }
            throw ValidationException::withMessages(['results' => self::LOCKED_MESSAGE]);
        }
        $journal = $candidate->journalChanges();
        try {
            $candidate->save();
        } catch (UniqueConstraintViolationException) {
            // Même numéro enregistré au même instant par quelqu'un d'autre : la base a refusé
            // le doublon ; on répond comme la validation, et la photo tout juste stockée est retirée.
            if (($validated['photo_path'] ?? null) && $validated['photo_path'] !== $old) {
                Storage::disk('public')->delete($validated['photo_path']);
            }
            throw ValidationException::withMessages(['ballot_order' => 'Ce numéro d’ordre vient d’être attribué à un autre candidat de cette liste.']);
        }
        if ($creating || $journal) {
            CandidateResultLog::record($creating ? 'candidate_created' : 'candidate_updated', $candidate->category,
                [['candidate' => $candidate->load('councilCategory')->journalLabel(), 'fields' => $journal]]);
        }

        if ($old && $old !== $candidate->photo_path) {
            Storage::disk('public')->delete($old);
        }
    }
}
