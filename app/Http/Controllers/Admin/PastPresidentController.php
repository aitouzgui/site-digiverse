<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PastPresident;
use App\Models\Setting;
use App\Support\HeritageShow;
use App\Support\PortraitProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Anciens Bâtonniers (« Mémoire du Barreau »), repris de digiveille-vote :
 * la galerie des mandats et les réglages de sa présentation.
 *
 * Une fiche = un mandat. L'ordre se règle ici (flèches, ou « Trier par mandat ») ;
 * une fiche désactivée sort de la présentation sans être supprimée. Pas de
 * pagination : une galerie compte quelques dizaines de mandats.
 */
class PastPresidentController extends Controller
{
    /** Matriciels seulement : un SVG est un document exécutable. */
    private const PHOTO_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'];

    private const SOUNDTRACK_RULES = ['nullable', 'file', 'mimes:mp3,mpga,ogg,oga,m4a,mp4', 'max:12288'];

    public function index(Request $request)
    {
        $all = PastPresident::ordered()->get();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('statut', '');

        $presidents = $all
            ->when($search !== '', fn (Collection $c) => $c->filter(fn (PastPresident $p) => Str::contains(
                Str::lower($p->name_fr.' '.$p->name_ar.' '.$p->termLabel()),
                Str::lower($search),
            )))
            ->when($status === 'actif', fn (Collection $c) => $c->where('is_active', true))
            ->when($status === 'inactif', fn (Collection $c) => $c->where('is_active', false));

        $active = $all->where('is_active', true);

        return view('admin.heritage.index', [
            'presidents' => $presidents,
            'positions'  => $all->pluck('id')->flip(),
            'total'      => $all->count(),
            'activeCount'=> $active->count(),
            'span'       => $active->isEmpty() ? null : [$active->min('term_start'), $active->max(fn ($p) => $p->term_end ?? $p->term_start)],
            'search'     => $search,
            'status'     => $status,
            'seconds'    => HeritageShow::seconds(),
        ]);
    }

    public function create()
    {
        return view('admin.heritage.form', ['president' => new PastPresident(['is_active' => true])]);
    }

    public function edit(PastPresident $president)
    {
        return view('admin.heritage.form', ['president' => $president]);
    }

    public function store(Request $request)
    {
        $president = $this->save($request, new PastPresident);

        return redirect()->route('admin.heritage.index')
            ->with('status', "« {$president->name_fr} » a été ajouté à la galerie des anciens Bâtonniers.");
    }

    public function update(Request $request, PastPresident $president)
    {
        $this->save($request, $president);

        return redirect()->route('admin.heritage.index')
            ->with('status', "La fiche de « {$president->name_fr} » a été mise à jour.");
    }

    /** Retire la fiche de la présentation, ou l'y remet, sans la supprimer. */
    public function toggle(PastPresident $president)
    {
        $president->update(['is_active' => ! $president->is_active]);

        return back()->with('status', $president->is_active
            ? "« {$president->name_fr} » figure de nouveau dans la présentation."
            : "« {$president->name_fr} » a été retiré de la présentation.");
    }

    /** Monte ou descend la fiche d'un rang. */
    public function move(Request $request, PastPresident $president)
    {
        $direction = $request->input('direction') === 'up' ? -1 : 1;
        $list = PastPresident::ordered()->get()->values();
        $index = $list->search(fn (PastPresident $p) => $p->id === $president->id);
        $target = $index + $direction;

        if ($index !== false && $target >= 0 && $target < $list->count()) {
            $items = $list->all();
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
            $this->writeOrder(collect($items));
        }

        return back();
    }

    /** Remet toute la galerie dans l'ordre des mandats. */
    public function sortChronologically()
    {
        $this->writeOrder(PastPresident::orderBy('term_start')->orderBy('term_end')->orderBy('id')->get());

        return back()->with('status', 'La galerie suit désormais l’ordre des mandats.');
    }

    public function destroy(PastPresident $president)
    {
        $name = $president->name_fr;
        $photo = $president->photo;
        $president->delete();
        PastPresident::deletePhotoFiles($photo);

        return redirect()->route('admin.heritage.index')->with('status', "« {$name} » a été supprimé de la galerie.");
    }

    public function editSettings()
    {
        return view('admin.heritage.settings', [
            'values' => [
                'intro_title_fr' => (string) Setting::get(HeritageShow::INTRO_TITLE_FR, ''),
                'intro_title_ar' => (string) Setting::get(HeritageShow::INTRO_TITLE_AR, ''),
                'intro_text_fr'  => (string) Setting::get(HeritageShow::INTRO_TEXT_FR, ''),
                'intro_text_ar'  => (string) Setting::get(HeritageShow::INTRO_TEXT_AR, ''),
                'outro_text_fr'  => (string) Setting::get(HeritageShow::OUTRO_TEXT_FR, ''),
                'outro_text_ar'  => (string) Setting::get(HeritageShow::OUTRO_TEXT_AR, ''),
                'seconds'        => HeritageShow::seconds(),
                'style'          => HeritageShow::style(),
                'show_number'    => HeritageShow::showNumber(),
            ],
            'soundtrackUrl' => HeritageShow::soundtrackUrl(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'intro_title_fr'    => 'nullable|string|max:120',
            'intro_title_ar'    => 'nullable|string|max:120',
            'intro_text_fr'     => 'nullable|string|max:300',
            'intro_text_ar'     => 'nullable|string|max:300',
            'outro_text_fr'     => 'nullable|string|max:300',
            'outro_text_ar'     => 'nullable|string|max:300',
            'seconds'           => 'required|integer|min:'.HeritageShow::SECONDS_MIN.'|max:'.HeritageShow::SECONDS_MAX,
            'style'             => ['required', Rule::in(array_keys(HeritageShow::STYLES))],
            'show_number'       => 'nullable|boolean',
            'soundtrack'        => self::SOUNDTRACK_RULES,
            'remove_soundtrack' => 'nullable|boolean',
        ], [
            'seconds.min'    => 'La durée par portrait doit être d’au moins '.HeritageShow::SECONDS_MIN.' secondes.',
            'seconds.max'    => 'La durée par portrait ne peut pas dépasser '.HeritageShow::SECONDS_MAX.' secondes.',
            'soundtrack.mimes' => 'La bande-son doit être un fichier MP3, OGG ou M4A.',
            'soundtrack.max' => 'La bande-son ne doit pas dépasser 12 Mo.',
        ]);

        foreach ([
            HeritageShow::INTRO_TITLE_FR => 'intro_title_fr',
            HeritageShow::INTRO_TITLE_AR => 'intro_title_ar',
            HeritageShow::INTRO_TEXT_FR  => 'intro_text_fr',
            HeritageShow::INTRO_TEXT_AR  => 'intro_text_ar',
            HeritageShow::OUTRO_TEXT_FR  => 'outro_text_fr',
            HeritageShow::OUTRO_TEXT_AR  => 'outro_text_ar',
        ] as $key => $field) {
            Setting::set($key, trim((string) ($data[$field] ?? '')));
        }
        Setting::set(HeritageShow::SECONDS, (string) $data['seconds']);
        Setting::set(HeritageShow::STYLE, $data['style']);
        Setting::set(HeritageShow::SHOW_NUMBER, $request->boolean('show_number') ? '1' : null);

        $previous = HeritageShow::soundtrackPath();
        if ($request->hasFile('soundtrack')) {
            $file = $request->file('soundtrack');
            $extension = strtolower($file->getClientOriginalExtension() ?: 'mp3');
            $extension = in_array($extension, ['mp3', 'ogg', 'oga', 'm4a'], true) ? $extension : 'mp3';
            Setting::set(HeritageShow::SOUNDTRACK, $file->storeAs(HeritageShow::SOUNDTRACK_DIRECTORY, Str::uuid().'.'.$extension, 'public'));
        } elseif ($request->boolean('remove_soundtrack')) {
            Setting::set(HeritageShow::SOUNDTRACK, null);
        }
        if ($previous && ($request->hasFile('soundtrack') || $request->boolean('remove_soundtrack'))) {
            Storage::disk('public')->delete($previous);
        }

        return redirect()->route('admin.heritage.settings')->with('status', 'Les réglages de la présentation ont été enregistrés.');
    }

    private function save(Request $request, PastPresident $president): PastPresident
    {
        $maxYear = (int) now()->year + 1;

        $validated = $request->validate([
            'name_fr'      => 'required|string|max:150',
            'name_ar'      => 'nullable|string|max:150',
            'term_start'   => 'required|integer|min:1900|max:'.$maxYear,
            'term_end'     => 'nullable|integer|gte:term_start|max:'.$maxYear,
            'biography_fr' => 'nullable|string|max:1200',
            'biography_ar' => 'nullable|string|max:1200',
            'photo'        => self::PHOTO_RULES,
            'remove_photo' => 'nullable|boolean',
        ], [
            'name_fr.required'    => 'Le nom en français est requis.',
            'term_start.required' => 'L’année de début du mandat est requise.',
            'term_end.gte'        => 'La fin du mandat ne peut pas précéder son début.',
            'photo.image'         => 'La photographie doit être une image (JPG, PNG ou WebP).',
            'photo.max'           => 'La photographie ne doit pas dépasser 12 Mo.',
        ]);

        $data = [
            'name_fr'      => trim($validated['name_fr']),
            'name_ar'      => trim((string) ($validated['name_ar'] ?? '')) ?: null,
            'term_start'   => (int) $validated['term_start'],
            'term_end'     => filled($validated['term_end'] ?? null) ? (int) $validated['term_end'] : null,
            'biography_fr' => trim((string) ($validated['biography_fr'] ?? '')) ?: null,
            'biography_ar' => trim((string) ($validated['biography_ar'] ?? '')) ?: null,
            'is_active'    => $request->boolean('is_active'),
        ];

        $previousPhoto = $president->photo;
        if ($request->hasFile('photo')) {
            try {
                $data['photo'] = PortraitProcessor::store($request->file('photo'), PastPresident::PHOTO_DIRECTORY);
            } catch (RuntimeException) {
                throw ValidationException::withMessages(['photo' => 'Cette image n’a pas pu être lue. Essayez un autre fichier JPG, PNG ou WebP.']);
            }
        } elseif ($request->boolean('remove_photo')) {
            $data['photo'] = null;
        }

        $creating = ! $president->exists;
        $president->fill($data)->save();

        if (array_key_exists('photo', $data) && $previousPhoto && $previousPhoto !== $president->photo) {
            PastPresident::deletePhotoFiles($previousPhoto);
        }

        // Une nouvelle fiche prend sa place dans la chronologie : saisir les
        // Bâtonniers dans le désordre ne demande pas de les remettre en ordre.
        if ($creating) {
            $others = PastPresident::whereKeyNot($president->id)->ordered()->get()->values();
            $position = $others->search(fn (PastPresident $p) => $p->term_start > $president->term_start);
            $items = $others->all();
            array_splice($items, $position === false ? count($items) : $position, 0, [$president]);
            $this->writeOrder(collect($items));
        }

        return $president;
    }

    /** Réécrit les rangs 1…n. */
    private function writeOrder(Collection $items): void
    {
        foreach ($items->values() as $rank => $item) {
            if ($item->sort_order !== $rank + 1) {
                $item->update(['sort_order' => $rank + 1]);
            }
        }
    }
}
