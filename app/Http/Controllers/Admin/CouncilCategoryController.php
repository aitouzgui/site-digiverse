<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CouncilCategory;
use Illuminate\Http\Request;

/** Catégories du Conseil de l'Ordre : chacune a ses candidats et son nombre de sièges. */
class CouncilCategoryController extends Controller
{
    public function index()
    {
        return view('admin.candidates.categories', [
            'categories'    => CouncilCategory::ordered()->withCount([
                'candidates',
                'candidates as published_count' => fn ($q) => $q->where('is_published', true),
            ])->get(),
            'uncategorized' => Candidate::where('category', 'conseil')->whereNull('council_category_id')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, 'new');
        $data['position'] ??= (int) CouncilCategory::max('position') + 1;
        CouncilCategory::create($data);

        return redirect()->route('admin.council-categories.index')->with('status', 'Catégorie ajoutée.');
    }

    public function update(Request $request, CouncilCategory $councilCategory)
    {
        $councilCategory->update($this->validated($request, 'cat'.$councilCategory->id));

        return redirect()->route('admin.council-categories.index')->with('status', 'Catégorie enregistrée.');
    }

    public function destroy(CouncilCategory $councilCategory)
    {
        if ($count = $councilCategory->candidates()->count()) {
            return back()->withErrors(['delete' => "« {$councilCategory->name_fr} » a {$count} candidat(s) : déplacez-les ou supprimez-les avant de supprimer la catégorie."]);
        }
        $councilCategory->delete();

        return redirect()->route('admin.council-categories.index')->with('status', 'Catégorie supprimée.');
    }

    /** Validation d'une ligne ; $bag isole les erreurs de chaque formulaire de la page. */
    private function validated(Request $request, string $bag): array
    {
        return $request->validateWithBag($bag, [
            'name_fr'     => 'required|string|max:120',
            'name_ar'     => 'nullable|string|max:120',
            'seats'       => 'nullable|integer|min:1|max:999',
            'women_seats' => ['nullable', 'integer', 'min:0', function ($attribute, $value, $fail) use ($request) {
                if (filled($request->input('seats')) && (int) $value > (int) $request->input('seats')) {
                    $fail('Les sièges réservés aux femmes ne peuvent pas dépasser le nombre d’élus.');
                }
            }],
            'position'    => 'nullable|integer|min:0|max:999',
        ], [
            'name_fr.required' => 'Le nom de la catégorie est requis.',
        ]);
    }
}
