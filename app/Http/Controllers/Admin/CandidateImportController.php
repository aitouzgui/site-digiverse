<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\CouncilCategory;
use App\Support\CandidatesSpreadsheet;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Import de la liste des candidats depuis Excel/CSV, pour une élection (Bâtonnier ou Conseil).
 *
 * Tout ou rien : à la moindre ligne en erreur, rien n'est enregistré. Un candidat déjà saisi
 * (même matricule dans la même élection) est mis à jour, jamais dupliqué : on peut réimporter
 * un fichier corrigé. Les candidats absents du fichier ne sont ni modifiés ni supprimés.
 */
class CandidateImportController extends Controller
{
    private const MAX_ERRORS = 30;

    public function show(Request $request)
    {
        $category = $this->category($request);

        return view('admin.candidates.import', [
            'category'          => $category,
            'councilCategories' => CouncilCategory::ordered()->get(),
            'councilChoice'     => $this->councilChoice($request, $category),
            'listChoice'        => $this->listChoice($request, $category),
            'resultsPublished'  => Candidate::resultsPublished(),
            // Plus grand envoi accepté par ce serveur (réglages PHP), affiché pour le ZIP des photos.
            'uploadLimit'       => round(UploadedFile::getMaxFilesize() / 1048576).' Mo',
        ]);
    }

    /** Modèle restreint à la catégorie du Conseil et à la liste choisies. */
    public function template(Request $request)
    {
        $category = $this->category($request);
        $council = $this->councilChoice($request, $category);
        $list = $this->listChoice($request, $category);
        $parts = [Candidate::CATEGORIES[$category]['label'],
            $council !== 'file' ? CouncilCategory::find($council)?->name_fr : null,
            $list === 'women' ? 'liste des femmes' : ($list === 'general' && $category === 'conseil' ? 'liste generale' : null)];
        $name = 'candidats-'.Str::slug(implode(' ', array_filter($parts))).'-'.now()->format('Y-m-d').'.xlsx';

        return response()->download(CandidatesSpreadsheet::template($category,
            $council === 'file' ? null : (int) $council, $list === 'file' ? null : $list), $name)->deleteFileAfterSend();
    }

    public function import(Request $request)
    {
        $request->validate([
            'category' => ['required', Rule::in(array_keys(Candidate::CATEGORIES))],
            // Catégorie du Conseil et liste : choisies pour tout le fichier, ou lues dans ses colonnes (« file »).
            'council_category' => ['nullable', function ($attribute, $value, $fail) {
                if ($value !== 'file' && ! CouncilCategory::whereKey($value)->exists()) {
                    $fail('Choisissez une catégorie du Conseil.');
                }
            }],
            'list' => ['nullable', Rule::in(['general', 'women', 'file'])],
            'file'     => 'required|file|max:2048|extensions:xlsx,csv',
        ], [
            'file.required' => 'Choisissez le fichier des candidats.',
            'file.extensions' => 'Le fichier doit être au format Excel (.xlsx) ou CSV.',
            'file.max' => 'Le fichier ne doit pas dépasser 2 Mo.',
        ]);
        $category = $request->input('category');
        $fixedCouncil = $category === 'conseil' && $this->councilChoice($request, $category) !== 'file'
            ? CouncilCategory::find($this->councilChoice($request, $category)) : null;
        $fixedList = $category === 'conseil' && $this->listChoice($request, $category) !== 'file' ? $this->listChoice($request, $category) : null;
        $back = redirect()->route('admin.candidates.import', array_filter([
            'category' => $category,
            'council_category' => $category === 'conseil' ? $this->councilChoice($request, $category) : null,
            'list' => $category === 'conseil' ? $this->listChoice($request, $category) : null,
        ]));

        // Résultats en ligne : un candidat ajouté (sans voix) ou renommé changerait l'accueil sans relecture.
        if (Candidate::resultsPublished()) {
            return $back->withErrors(['file' => 'Les résultats sont en ligne : retirez-les d’abord de l’accueil (écran Résultats), importez, puis republiez.']);
        }

        try {
            $rows = CandidatesSpreadsheet::read($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        } catch (\RuntimeException $e) {
            return $back->withErrors(['file' => $e->getMessage()]);
        }
        if ($rows->isEmpty()) {
            return $back->withErrors(['file' => 'Aucun candidat dans le fichier : une ligne par candidat sous l’en-tête.']);
        }

        $isCouncil = $category === 'conseil';
        $councilCategories = CouncilCategory::all();
        $existing = Candidate::where('category', $category)->get();
        $byMatricule = $existing->keyBy(fn (Candidate $c) => Str::upper((string) $c->matricule));

        $errors = [];
        $entries = [];      // lignes valides : [line, candidate|null, attributs, numéro explicite|null]
        $seen = [];         // matricule => ligne
        foreach ($rows as $row) {
            $at = "Ligne {$row['line']}";
            $matricule = CandidatesSpreadsheet::matricule($row['matricule'] ?? '');
            $name = trim((string) ($row['nom'] ?? ''));
            $lineErrors = [];

            if ($matricule === '') {
                $lineErrors[] = 'matricule manquant';
            } elseif (! preg_match('/^[A-Za-z0-9\/-]{1,20}$/', $matricule)) {
                $lineErrors[] = "matricule « {$matricule} » invalide (chiffres, lettres, « - » ou « / », 20 caractères au plus)";
            } elseif (isset($seen[Str::upper($matricule)])) {
                $lineErrors[] = "matricule {$matricule} déjà présent ligne {$seen[Str::upper($matricule)]}";
            }
            if ($name === '') {
                $lineErrors[] = 'nom manquant';
            } elseif (mb_strlen($name) > 255) {
                $lineErrors[] = 'nom trop long (255 caractères au plus)';
            }

            $date = CandidatesSpreadsheet::date($row['date'] ?? null);
            if ($date === false) {
                $lineErrors[] = '« '.$row['date'].' » n’est pas une date (attendu : jj/mm/aaaa)';
            } elseif ($date && ($date->year < 1950 || $date->isFuture())) {
                $lineErrors[] = 'date d’enregistrement hors limites ('.$date->format('d/m/Y').')';
            }

            $listCell = trim((string) ($row['liste'] ?? ''));
            $list = match (Spreadsheet::key($listCell)) {
                '' => $fixedList ?? 'general',
                'general', 'generale', 'liste generale' => 'general',
                'women', 'femmes', 'femme', 'liste des femmes', 'liste femmes' => 'women',
                default => null,
            };
            if ($list === null) {
                $lineErrors[] = "« {$listCell} » n’est pas une liste (Liste générale ou Liste des femmes)";
            } elseif ($isCouncil && $fixedList && $list !== $fixedList) {
                // Colonne contraire au choix fait à l'écran : on ne tranche pas à la place de l'opérateur.
                $lineErrors[] = "la colonne Liste indique « {$listCell} », or l’import est pour la ".mb_strtolower(Candidate::LISTS[$fixedList]);
            }

            $councilId = null;
            if ($isCouncil) {
                $categoryCell = trim((string) ($row['categorie'] ?? ''));
                $wanted = Spreadsheet::key($categoryCell);
                $match = $wanted === '' ? $fixedCouncil : $councilCategories->first(fn (CouncilCategory $c) => in_array($wanted, [Spreadsheet::key($c->name_fr), Spreadsheet::key((string) $c->name_ar)], true));
                if (! $match) {
                    $lineErrors[] = $wanted === ''
                        ? 'catégorie du Conseil manquante (choisissez-la à l’écran ou remplissez la colonne Catégorie)'
                        : "« {$categoryCell} » n’est pas une catégorie du Conseil (créez-la d’abord dans « Catégories du Conseil »)";
                } elseif ($fixedCouncil && $match->id !== $fixedCouncil->id) {
                    $lineErrors[] = "la colonne Catégorie indique « {$categoryCell} », or l’import est pour « {$fixedCouncil->name_fr} »";
                }
                $councilId = $match?->id;
            } else {
                $list = 'general'; // le bâtonnier : liste unique
            }

            $number = null;
            $rawNumber = trim((string) ($row['numero'] ?? ''));
            if ($rawNumber !== '') {
                if (! preg_match('/^\d+([.,]0+)?$/', $rawNumber) || (int) $rawNumber < 1 || (int) $rawNumber > 999) {
                    $lineErrors[] = "n° d’ordre « {$rawNumber} » invalide (1 à 999)";
                } else {
                    $number = (int) $rawNumber;
                }
            }

            if ($lineErrors) {
                $errors[] = "{$at} : ".implode(' ; ', $lineErrors).'.';

                continue;
            }
            $seen[Str::upper($matricule)] = $row['line'];
            // Exact d'abord ; sinon sans zéros de tête (Excel lit « 02007 » comme 2007), s'il n'y a qu'un candidat.
            $candidate = $byMatricule->get(Str::upper($matricule));
            if (! $candidate) {
                $loose = $existing->filter(fn (Candidate $c) => $c->matricule !== null && ltrim(Str::upper($c->matricule), '0') === ltrim(Str::upper($matricule), '0'));
                if ($loose->count() === 1) {
                    $candidate = $loose->first();
                    $matricule = $candidate->matricule;
                }
            }
            $entries[] = [
                'line'      => $row['line'],
                'candidate' => $candidate,
                'number'    => $number,
                'attributes' => array_filter([
                    'matricule' => $matricule,
                    'name_fr' => $name,
                    'name_ar' => trim((string) ($row['nom_ar'] ?? '')) ?: null,
                    'registered_at' => $date ?: null,
                    'council_category_id' => $councilId,
                    'list' => $list,
                ], fn ($v, $k) => $v !== null || in_array($k, ['council_category_id'], true), ARRAY_FILTER_USE_BOTH),
            ];
        }

        // Numéros d'ordre : état final = candidats hors fichier (inchangés) + lignes du fichier.
        // Un candidat existant sans n° dans le fichier garde le sien s'il reste dans la même liste.
        $group = fn (array $a) => ($a['council_category_id'] ?? 0).'|'.$a['list'];
        $taken = [];        // groupe => [n° => libellé]
        $inFile = collect($entries)->pluck('candidate')->filter()->pluck('id')->all();
        foreach ($existing->whereNotIn('id', $inFile) as $other) {
            $taken[($other->council_category_id ?? 0).'|'.$other->list][$other->ballot_order] = "{$other->name_fr} (déjà saisi)";
        }
        foreach ($entries as $i => $entry) {
            $c = $entry['candidate'];
            if ($entry['number'] === null && $c && $group(['council_category_id' => $c->council_category_id, 'list' => $c->list]) === $group($entry['attributes'])) {
                $entries[$i]['number'] = $c->ballot_order;
            }
        }
        foreach ($entries as $entry) {
            if ($entry['number'] === null) {
                continue;
            }
            $g = $group($entry['attributes']);
            if (isset($taken[$g][$entry['number']])) {
                $errors[] = "Ligne {$entry['line']} : n° d’ordre {$entry['number']} déjà pris dans cette liste par {$taken[$g][$entry['number']]}.";

                continue;
            }
            $taken[$g][$entry['number']] = "la ligne {$entry['line']}";
        }

        if ($errors) {
            return $back->withErrors(['file' => 'Import refusé : rien n’a été enregistré. Corrigez le fichier puis réimportez-le.'])
                ->with('importErrors', count($errors) > self::MAX_ERRORS
                    ? [...array_slice($errors, 0, self::MAX_ERRORS), '… et '.(count($errors) - self::MAX_ERRORS).' autre(s) erreur(s).']
                    : $errors);
        }

        // Sans n° : à la suite de la liste, dans l'ordre du fichier.
        foreach ($entries as $i => $entry) {
            if ($entry['number'] === null) {
                $g = $group($entry['attributes']);
                $entries[$i]['number'] = empty($taken[$g]) ? 1 : max(array_keys($taken[$g])) + 1;
                $taken[$g][$entries[$i]['number']] = "la ligne {$entry['line']}";
            }
        }
        if ($over = collect($entries)->first(fn ($e) => $e['number'] > 999)) {
            return $back->withErrors(['file' => "Ligne {$over['line']} : plus de 999 candidats dans cette liste."]);
        }

        $created = 0;
        $updated = 0;
        $journal = [];
        $publish = $request->boolean('publish');
        DB::transaction(function () use ($entries, $category, $publish, &$created, &$updated, &$journal) {
            // Les candidats existants qui changent de n° peuvent s'échanger leurs places : on les écarte
            // d'abord (n° provisoires hors plage), sinon l'index unique refuserait l'échange en cours de route.
            $moving = collect($entries)->filter(fn ($e) => $e['candidate'] && $e['candidate']->ballot_order !== $e['number'])->pluck('candidate.id');
            if ($moving->isNotEmpty()) {
                Candidate::whereIn('id', $moving)->update(['ballot_order' => DB::raw('ballot_order + 30000')]);
            }
            foreach ($entries as $entry) {
                $candidate = $entry['candidate'] ?? new Candidate(['category' => $category, 'is_published' => $publish]);
                $candidate->fill([...$entry['attributes'], 'ballot_order' => $entry['number']]);
                if ($candidate->registered_at) {
                    $candidate->bar_since = $candidate->registered_at->year;
                }
                // Le n° provisoire (+30000) n'a été écrit qu'en base : le modèle garde le n° d'avant l'import.
                $fields = $candidate->journalChanges();
                if (! $candidate->exists) {
                    $created++;
                } elseif ($candidate->isDirty()) {
                    $updated++;
                }
                $candidate->save();
                if (! $entry['candidate'] || $fields) {
                    $journal[] = ['candidate' => $candidate->load('councilCategory')->journalLabel().($entry['candidate'] ? '' : ' — ajouté'), 'fields' => $fields];
                }
            }
            CandidateResultLog::record('candidates_imported', $category, $journal ?: null);
        });

        $unchanged = count($entries) - $created - $updated;

        return $back->with('status', trim(sprintf(
            'Import terminé : %d candidat(s) ajouté(s)%s, %d mis à jour, %d inchangé(s). %s',
            $created, $created ? ($publish ? ' et publié(s)' : ' (masqués sur l’accueil)') : '', $updated, $unchanged,
            $created ? 'Ajoutez les photos en une fois (étape 4) ou depuis la fiche de chaque candidat.' : '',
        )));
    }

    /** Catégorie du Conseil choisie : son id, ou « file » (lue dans la colonne Catégorie). Par défaut, la première. */
    private function councilChoice(Request $request, string $category): string
    {
        $choice = (string) $request->input('council_category', $request->query('council_category', ''));
        if ($category !== 'conseil' || $choice === 'file') {
            return 'file';
        }

        return (string) (CouncilCategory::whereKey($choice)->value('id') ?? CouncilCategory::ordered()->value('id') ?? 'file');
    }

    /** Liste choisie : general, women, ou « file » (lue dans la colonne Liste). Par défaut, la liste générale. */
    private function listChoice(Request $request, string $category): string
    {
        $choice = (string) $request->input('list', $request->query('list', 'general'));

        return $category !== 'conseil' ? 'general' : (in_array($choice, ['general', 'women', 'file'], true) ? $choice : 'general');
    }

    private function category(Request $request): string
    {
        $category = $request->input('category', $request->query('category'));

        return array_key_exists((string) $category, Candidate::CATEGORIES) ? $category : Candidate::activeCategory();
    }
}
