<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\Setting;
use App\Support\ResultsSpreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Résultats du scrutin de la catégorie affichée : saisie des voix (à la main ou par import
 * Excel), élus, publication sur l'accueil, journal.
 */
class CandidateResultsController extends Controller
{
    /** Saisie des résultats de la catégorie affichée sur l'accueil. */
    public function results()
    {
        return view('admin.candidates.results', [
            'results'        => Candidate::results(),
            'activeCategory' => Candidate::activeCategory(),
            'isPublished'    => Candidate::resultsPublished(),
            'sectionOn'      => Candidate::sectionEnabled(),
            'logs'           => CandidateResultLog::with('user')->latest('id')->limit(30)->get(),
        ]);
    }

    /**
     * Enregistre voix et élus. « publish » met les résultats en ligne, mais seulement si
     * chaque candidat publié a ses voix saisies : un résultat partiel publié par erreur
     * serait lu comme officiel. « unpublish » les retire de l'accueil.
     */
    public function saveResults(Request $request)
    {
        // Publier ou retirer change ce que tout le monde voit : on redemande le mot de passe
        // (clic accidentel, session laissée ouverte). Vérifié avant tout enregistrement.
        if (in_array($request->input('action'), ['publish', 'unpublish'], true)
            && ! Hash::check((string) $request->input('password'), (string) $request->user()->password)) {
            CandidateResultLog::record('password_refused', Candidate::activeCategory());

            return back()->withInput($request->except('password'))
                ->withErrors(['password' => 'Mot de passe incorrect : rien n’a été enregistré ni publié.']);
        }

        $validated = $request->validate([
            'votes'    => 'array',
            'votes.*'  => 'nullable|integer|min:0|max:10000000',
            'elected'  => 'array',
            'action'   => ['required', Rule::in(['save', 'publish', 'unpublish'])],
        ], ['votes.*.integer' => 'Le nombre de voix doit être un nombre entier.', 'votes.*.min' => 'Le nombre de voix ne peut pas être négatif.']);

        // Tout ou rien : voix, élus, journal et publication sont enregistrés ensemble. Une erreur
        // en cours de route ne laisse pas une partie des voix enregistrées sans trace au journal.
        return DB::transaction(fn () => $this->persistResults($request, $validated));
    }

    private function persistResults(Request $request, array $validated)
    {
        $category = Candidate::activeCategory();
        // Lignes verrouillées : deux enregistrements simultanés ne s'écrasent pas à moitié.
        $candidates = Candidate::published()->where('category', $category)->with('councilCategory')->lockForUpdate()->get();
        $changes = [];
        foreach ($candidates as $candidate) {
            $votes = $validated['votes'][$candidate->id] ?? null;
            $candidate->fill([
                'votes'      => $votes === null || $votes === '' ? null : (int) $votes,
                'is_elected' => (bool) ($validated['elected'][$candidate->id] ?? false),
            ]);
            if ($candidate->isDirty(['votes', 'is_elected'])) {
                $changes[] = [
                    'candidate' => ($candidate->councilCategory ? $candidate->councilCategory->name_fr.' · ' : '')."n°{$candidate->ballot_order} {$candidate->name_fr}",
                    'votes'     => [$candidate->getOriginal('votes'), $candidate->votes],
                    'elected'   => [(bool) $candidate->getOriginal('is_elected'), $candidate->is_elected],
                ];
            }
            $candidate->save();
        }

        // Chaque enregistrement est tracé (qui, quand, quelles voix avant → après).
        $log = fn (string $action) => CandidateResultLog::create([
            'user_id' => $request->user()?->id, 'user_email' => $request->user()?->email,
            'action' => $action, 'category' => $category, 'changes' => $changes ?: null, 'ip' => $request->ip(),
        ]);

        if ($validated['action'] === 'publish') {
            $missing = $candidates->whereNull('votes')->count();
            if ($missing) {
                $log('publish_refused');

                return back()->withErrors(['action' => "Publication refusée : les voix de {$missing} candidat(s) ne sont pas saisies."]);
            }
            Setting::set('candidates_results_published', '1');
            $log('publish');
            // Publication non bloquée (égalités, désistements…), mais l'écart est signalé.
            $mismatches = Candidate::electedMismatches();

            return back()->with('status', 'Résultats publiés sur l’accueil.')->with('warnings', $mismatches);
        }

        if ($validated['action'] === 'unpublish') {
            Setting::set('candidates_results_published', '0');
            $log('unpublish');

            return back()->with('status', 'Résultats retirés de l’accueil.');
        }

        $log('save');

        $mismatches = Candidate::electedMismatches();

        return back()->with('status', 'Résultats enregistrés.'.(Candidate::resultsPublished() ? ' Ils sont en ligne.' : ' Ils ne sont pas encore publiés.'))
            ->with('warnings', $mismatches);
    }

    /** Modèle Excel des voix : candidats publiés de la catégorie affichée, voix déjà saisies. */
    public function resultsTemplate()
    {
        $name = 'voix-'.Str::slug(Candidate::CATEGORIES[Candidate::activeCategory()]['label']).'-'.now()->format('Y-m-d').'.xlsx';

        return response()->download(ResultsSpreadsheet::template(), $name)->deleteFileAfterSend();
    }

    /**
     * Import des voix depuis le fichier rempli (après la fin du vote). Tout ou rien : à la
     * moindre ligne en erreur, rien n'est enregistré et chaque problème est listé avec sa ligne.
     * Ne coche aucun élu et ne publie rien : on vérifie à l'écran, puis on publie.
     */
    public function importResults(Request $request)
    {
        $request->validate(
            ['file' => 'required|file|max:2048|extensions:xlsx,csv'],
            ['file.required' => 'Choisissez le fichier des voix.', 'file.extensions' => 'Le fichier doit être au format Excel (.xlsx) ou CSV.', 'file.max' => 'Le fichier ne doit pas dépasser 2 Mo.'],
        );

        // Résultats en ligne : un import modifierait l'accueil sans relecture.
        if (Candidate::resultsPublished()) {
            return back()->withErrors(['file' => 'Les résultats sont en ligne : retirez-les d’abord de l’accueil, importez, vérifiez, puis republiez.']);
        }

        try {
            $rows = ResultsSpreadsheet::read($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $category = Candidate::activeCategory();
        $candidates = Candidate::published()->where('category', $category)->with('councilCategory')->get();
        $norm = fn ($v) => Str::of((string) $v)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->value();
        $stageLabel = $norm(Candidate::CATEGORIES[$category]['label']);
        $listOf = fn ($v) => match (true) {
            in_array($norm($v), ['', 'general', 'liste generale', 'generale'], true) => 'general',
            in_array($norm($v), ['women', 'liste des femmes', 'femmes', 'liste femmes'], true) => 'women',
            default => null,
        };

        $errors = [];
        $votes = [];      // id => voix (ligne sans voix : ignorée, compte dans « sans voix » ci-dessous)
        foreach ($rows as $row) {
            $at = "Ligne {$row['line']}";
            $raw = trim((string) ($row['voix'] ?? ''));
            if ($raw === '') {
                continue;
            }
            // « 1 234 » (espaces, espaces insécables) ou « 1234.0 » (cellule numérique Excel).
            $number = preg_replace('/[\s\x{00A0}\x{202F}]/u', '', $raw);
            if (str_starts_with($number, '=')) {
                $errors[] = "{$at} : formule sans résultat enregistré ({$raw}). Saisissez le nombre de voix, ou ouvrez le fichier dans Excel et enregistrez-le avant de réimporter.";

                continue;
            }
            if (! preg_match('/^\d+([.,]0+)?$/', $number)) {
                $errors[] = "{$at} : « {$raw} » n’est pas un nombre de voix (entier positif).";

                continue;
            }
            $count = (int) $number;

            $matricule = preg_replace('/\s+/u', '', (string) ($row['matricule'] ?? ''));
            if ($matricule !== '') {
                // Exact d'abord ; sinon sans zéros de tête (Excel lit « 02007 » comme 2007), s'il n'y a qu'un candidat.
                $candidate = $candidates->first(fn (Candidate $c) => strcasecmp((string) $c->matricule, $matricule) === 0);
                if (! $candidate) {
                    $loose = $candidates->filter(fn (Candidate $c) => $c->matricule !== null && ltrim($c->matricule, '0') === ltrim($matricule, '0'));
                    $candidate = $loose->count() === 1 ? $loose->first() : null;
                }
                if (! $candidate) {
                    $errors[] = "{$at} : le matricule {$matricule} ne correspond à aucun candidat publié de « ".Candidate::CATEGORIES[$category]['label'].' ».';

                    continue;
                }
                if (filled($row['ref'] ?? null) && (int) $row['ref'] !== $candidate->id) {
                    $errors[] = "{$at} : le matricule {$matricule} et la réf. {$row['ref']} désignent deux candidats différents.";

                    continue;
                }
            } elseif (filled($row['ref'] ?? null)) {
                $candidate = $candidates->firstWhere('id', (int) $row['ref']);
                if (! $candidate) {
                    $errors[] = "{$at} : la réf. {$row['ref']} ne correspond à aucun candidat publié de « ".Candidate::CATEGORIES[$category]['label'].' ».';

                    continue;
                }
            } else {
                $list = $listOf($row['liste'] ?? '');
                $order = (int) ($row['numero'] ?? 0);
                $catName = $norm($row['categorie'] ?? '');
                $matches = $candidates->filter(fn (Candidate $c) => $c->list === $list && $c->ballot_order === $order
                    && ($c->councilCategory
                        ? in_array($catName, [$norm($c->councilCategory->name_fr), $norm($c->councilCategory->name_ar)], true)
                        : in_array($catName, ['', $stageLabel], true)));
                if ($matches->count() !== 1) {
                    $errors[] = "{$at} : candidat introuvable (catégorie « ".($row['categorie'] ?? '')." », liste « ".($row['liste'] ?? '')." », n° ".($row['numero'] ?? '').'). Renseignez la colonne Matricule.';

                    continue;
                }
                $candidate = $matches->first();
            }

            if (isset($votes[$candidate->id])) {
                $errors[] = "{$at} : {$candidate->name_fr} (n° {$candidate->ballot_order}) figure deux fois dans le fichier.";

                continue;
            }
            $votes[$candidate->id] = $count;
        }

        if ($errors) {
            return back()->withErrors(['file' => 'Import refusé : rien n’a été enregistré. Corrigez le fichier puis réimportez-le.'])
                ->with('importErrors', count($errors) > 30
                    ? [...array_slice($errors, 0, 30), '… et '.(count($errors) - 30).' autre(s) erreur(s).']
                    : $errors);
        }
        if (! $votes) {
            return back()->withErrors(['file' => 'Aucune voix trouvée dans le fichier : remplissez la colonne « Voix ».']);
        }

        $changes = [];
        $recheck = false; // des voix changent là où des élus étaient déjà cochés
        // Voix et entrée au journal ensemble : jamais de voix importées sans trace.
        DB::transaction(function () use ($request, $category, $candidates, $votes, &$changes, &$recheck) {
            foreach ($candidates->whereIn('id', array_keys($votes)) as $candidate) {
                $candidate->votes = $votes[$candidate->id];
                if ($candidate->isDirty('votes')) {
                    $changes[] = [
                        'candidate' => ($candidate->councilCategory ? $candidate->councilCategory->name_fr.' · ' : '')."n°{$candidate->ballot_order} {$candidate->name_fr}",
                        'votes'     => [$candidate->getOriginal('votes'), $candidate->votes],
                        'elected'   => [(bool) $candidate->is_elected, (bool) $candidate->is_elected],
                    ];
                    $candidate->save();
                }
            }
            $changedIds = $candidates->whereIn('id', array_keys($votes))->filter(fn ($c) => $c->wasChanged('votes'))->pluck('council_category_id', 'id');
            $recheck = $changedIds->isNotEmpty() && $candidates->contains(fn ($c) => $c->is_elected
                && $changedIds->contains(fn ($cat) => $cat === $c->council_category_id));
            CandidateResultLog::create([
                'user_id' => $request->user()?->id, 'user_email' => $request->user()?->email,
                'action' => 'import', 'category' => $category, 'changes' => $changes ?: null, 'ip' => $request->ip(),
            ]);
        });

        $missing = $candidates->count() - count($votes);
        $notes = array_filter([
            $missing ? "{$missing} candidat(s) publié(s) absent(s) du fichier ou sans voix : leurs voix sont inchangées." : null,
        ]);
        $warnings = Candidate::electedMismatches();
        if ($recheck) {
            array_unshift($warnings, 'Des voix ont changé dans une catégorie où des élus étaient déjà cochés : le classement a pu changer, vérifiez les élus.');
        }

        return back()->with('status', count($votes).' candidat(s) : voix importées ('.count($changes).' modifiée(s)). Vérifiez, cochez les élus, puis publiez.'.($notes ? ' '.implode(' ', $notes) : ''))
            ->with('warnings', $warnings);
    }
}
