<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Support\CandidatePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use ZipArchive;

/**
 * Import groupé des photos d'une élection : un ZIP d'images nommées par matricule (« 02007.jpg »).
 *
 * Chaque photo est indépendante : un fichier inutilisable est ignoré et signalé, les autres passent.
 * L'archive n'est jamais décompressée sur le site : chaque image est lue en mémoire puis réencodée
 * (CandidatePhoto). Comme sur la fiche, une photo reste modifiable quand les résultats sont en ligne.
 */
class CandidatePhotoImportController extends Controller
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const MAX_FILES = 1000;
    private const MAX_BYTES = 5 * 1024 * 1024;
    /** Une image très compressée peut occuper des Go une fois ouverte : on borne ses pixels. */
    private const MAX_PIXELS = 40_000_000;
    private const MAX_ISSUES = 30;

    public function __invoke(Request $request)
    {
        $request->validate([
            'category' => ['required', Rule::in(array_keys(Candidate::CATEGORIES))],
            'photos'   => 'required|file|extensions:zip',
            'replace'  => 'nullable|boolean',
        ], [
            'photos.required' => 'Choisissez le fichier ZIP des photos.',
            'photos.uploaded' => 'Le fichier n’a pas pu être envoyé : il dépasse sans doute la taille acceptée par le serveur. Répartissez les photos en plusieurs ZIP.',
            'photos.extensions' => 'Le fichier doit être une archive ZIP (.zip).',
        ]);
        $category = $request->input('category');
        $back = redirect()->route('admin.candidates.import', ['category' => $category]);

        $zip = new ZipArchive;
        if ($zip->open($request->file('photos')->getRealPath(), ZipArchive::RDONLY) !== true) {
            return $back->withErrors(['photos' => 'Cette archive ZIP est illisible. Recréez-la puis réessayez.']);
        }
        if ($zip->numFiles > self::MAX_FILES) {
            $zip->close();

            return $back->withErrors(['photos' => 'L’archive contient plus de '.self::MAX_FILES.' fichiers : répartissez les photos en plusieurs ZIP.']);
        }

        set_time_limit(300);
        $candidates = Candidate::where('category', $category)->whereNotNull('matricule')->with('councilCategory')->get();
        $issues = [];
        $journal = [];
        $done = [];         // id du candidat => nom du fichier retenu
        $kept = $added = $replaced = 0;
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat ? str_replace('\\', '/', $stat['name']) : '';
                $file = basename($name);
                // Dossiers et fichiers cachés ajoutés par macOS : sans intérêt, non signalés.
                if ($name === '' || str_ends_with($name, '/') || str_starts_with($file, '.') || str_starts_with($name, '__MACOSX/')) {
                    continue;
                }
                $shown = Str::limit(mb_scrub($file), 80);
                if (! in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
                    $issues[] = "{$shown} : format non accepté (JPG, PNG ou WebP).";

                    continue;
                }

                $matches = $this->matching($candidates, pathinfo($file, PATHINFO_FILENAME));
                if ($matches->count() !== 1) {
                    $issues[] = "{$shown} : ".($matches->isEmpty() ? 'aucun candidat avec ce matricule dans cette élection.' : 'plusieurs candidats correspondent à ce matricule.');

                    continue;
                }
                $candidate = $matches->first();
                if (isset($done[$candidate->id])) {
                    $issues[] = "{$shown} : le candidat a déjà une photo dans cette archive ({$done[$candidate->id]}).";

                    continue;
                }
                $old = $candidate->photo_path;
                if ($old && ! $request->boolean('replace')) {
                    $kept++;

                    continue;
                }

                $path = $this->storePhoto($zip, $i, $stat['size']);
                if (! $path) {
                    $issues[] = "{$shown} : image illisible ou trop lourde (5 Mo au plus).";

                    continue;
                }
                $candidate->update(['photo_path' => $path]);
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
                $done[$candidate->id] = $shown;
                $old ? $replaced++ : $added++;
                $journal[] = ['candidate' => $candidate->journalLabel(), 'fields' => ['Photo' => [$old ? 'photo' : null, 'nouvelle photo']]];
            }
        } finally {
            $zip->close();
            // Même interrompu, l'import laisse la trace de ce qui a été changé.
            if ($journal) {
                CandidateResultLog::record('photos_imported', $category, $journal);
            }
        }

        $without = Candidate::where('category', $category)->whereNull('photo_path')->count();
        $count = count($issues);

        return $back
            ->with('status', "Photos : {$added} photo(s) ajoutée(s), {$replaced} remplacée(s), {$kept} déjà présente(s) et conservée(s), {$count} fichier(s) ignoré(s). Candidats encore sans photo : {$without}.")
            ->with('photoIssues', $count > self::MAX_ISSUES
                ? [...array_slice($issues, 0, self::MAX_ISSUES), '… et '.($count - self::MAX_ISSUES).' autre(s) fichier(s).']
                : $issues);
    }

    /** Candidats au matricule exact ; sinon, sans tenir compte des zéros de tête (« 318 » pour « 00318 »). */
    private function matching(Collection $candidates, string $name): Collection
    {
        $wanted = Str::upper(trim($name));
        $exact = $candidates->filter(fn (Candidate $c) => Str::upper($c->matricule) === $wanted);

        return $exact->isNotEmpty() ? $exact
            : $candidates->filter(fn (Candidate $c) => ltrim(Str::upper($c->matricule), '0') === ltrim($wanted, '0'));
    }

    /** Image de l'archive traitée et enregistrée ; null si elle est inutilisable. */
    private function storePhoto(ZipArchive $zip, int $index, int $size): ?string
    {
        if ($size < 1 || $size > self::MAX_BYTES) {
            return null;
        }
        $bytes = $zip->getFromIndex($index, self::MAX_BYTES);
        $info = $bytes ? @getimagesizefromstring($bytes) : false;
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'photo');
        try {
            file_put_contents($tmp, $bytes);

            return CandidatePhoto::store(new \SplFileInfo($tmp));
        } catch (\RuntimeException) {
            return null;
        } finally {
            @unlink($tmp);
        }
    }
}
