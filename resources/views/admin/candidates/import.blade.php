@extends('admin.layout')

@section('title', 'Importer des candidats')

@section('content')
    @php
        $isCouncil = $category === 'conseil';
        $step = 'me-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-primary-700 text-xs font-bold text-white';
        $select = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $target = array_filter(['category' => $category, 'council_category' => $isCouncil ? $councilChoice : null, 'list' => $isCouncil ? $listChoice : null]);
        $chosenCouncil = $councilCategories->firstWhere('id', (int) $councilChoice);
        $targetLabel = \App\Models\Candidate::CATEGORIES[$category]['label']
            .($isCouncil ? ' · '.($chosenCouncil?->name_fr ?? 'catégorie lue dans le fichier').' · '.($listChoice === 'file' ? 'liste lue dans le fichier' : \App\Models\Candidate::LISTS[$listChoice]) : '');
    @endphp

    <a href="{{ route('admin.candidates.index', ['category' => $category]) }}" class="text-sm text-gray-500 hover:text-gray-900">← Candidats</a>
    <p class="mt-3 max-w-3xl text-sm text-gray-500">
        Importez la liste des candidats d’une élection depuis Excel. Un candidat déjà saisi avec le même matricule est
        <strong class="font-medium text-gray-700">mis à jour</strong>, jamais ajouté en double : vous pouvez réimporter un fichier corrigé.
        Les candidats absents du fichier ne sont ni modifiés ni supprimés. Les photos s’ajoutent ensuite toutes ensemble (étape 4) ou depuis la fiche de chaque candidat.
    </p>

    @if ($resultsPublished)
        <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
            Les résultats sont en ligne : un import modifierait l’accueil sans relecture. Retirez-les d’abord de l’accueil depuis
            l’écran <a href="{{ route('admin.candidates.results') }}" class="font-semibold underline">Résultats</a>, importez, puis republiez.
        </p>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="space-y-4 xl:col-span-2" aria-label="Import">
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="font-medium text-gray-900"><span class="{{ $step }}">1</span> Choisir l’élection{{ $isCouncil ? ', la catégorie et la liste' : '' }}</p>
                <div class="mt-3 inline-flex rounded-lg bg-gray-100 p-1 text-sm" role="tablist">
                    @foreach (\App\Models\Candidate::CATEGORIES as $key => $meta)
                        <a href="{{ route('admin.candidates.import', ['category' => $key]) }}" role="tab" aria-selected="{{ $key === $category ? 'true' : 'false' }}"
                           @class(['rounded-md px-4 py-1.5 font-medium', 'bg-white text-gray-900 shadow-sm' => $key === $category, 'text-gray-500 hover:text-gray-900' => $key !== $category])>{{ $meta['label'] }}</a>
                    @endforeach
                </div>
                @if ($isCouncil && $councilCategories->isNotEmpty())
                    {{-- Recharge la page : le modèle et l'import suivent ce choix. --}}
                    <form method="GET" action="{{ route('admin.candidates.import') }}" class="mt-4 grid gap-3 sm:grid-cols-2" data-import-target>
                        <input type="hidden" name="category" value="conseil">
                        <div>
                            <label for="council_category" class="mb-1 block text-xs font-medium text-gray-600">Catégorie du Conseil</label>
                            <select id="council_category" name="council_category" class="{{ $select }}" data-autosubmit>
                                @foreach ($councilCategories as $councilCategory)
                                    <option value="{{ $councilCategory->id }}" @selected((string) $councilCategory->id === $councilChoice)>{{ $councilCategory->name_fr }}</option>
                                @endforeach
                                <option value="file" @selected($councilChoice === 'file')>Plusieurs : colonne « Catégorie » du fichier</option>
                            </select>
                        </div>
                        <div>
                            <label for="list" class="mb-1 block text-xs font-medium text-gray-600">Liste</label>
                            <select id="list" name="list" class="{{ $select }}" data-autosubmit>
                                <option value="general" @selected($listChoice === 'general')>Liste générale</option>
                                <option value="women" @selected($listChoice === 'women')>Liste des femmes</option>
                                <option value="file" @selected($listChoice === 'file')>Les deux : colonne « Liste » du fichier</option>
                            </select>
                        </div>
                        <noscript><button type="submit" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-semibold text-gray-700">Appliquer</button></noscript>
                    </form>
                    <p class="mt-3 text-xs text-gray-500">Import pour : <strong class="font-medium text-gray-800">{{ $targetLabel }}</strong>. Si le fichier a quand même une colonne Catégorie ou Liste qui contredit ce choix, la ligne est refusée.</p>
                @endif
                @if ($isCouncil && $councilCategories->isEmpty())
                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-inset ring-amber-200">
                        Aucune catégorie du Conseil : créez-les d’abord dans <a href="{{ route('admin.council-categories.index') }}" class="font-semibold underline">Catégories du Conseil</a>, la colonne « Catégorie » du fichier doit reprendre leur nom.
                    </p>
                @endif
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="font-medium text-gray-900"><span class="{{ $step }}">2</span> Télécharger le modèle</p>
                <p class="mt-1 text-xs text-gray-500">Pré-rempli avec les candidats déjà saisis pour « {{ $targetLabel }} » (vide sinon). Une ligne par candidat. L’export des candidats de digiveille-vote est accepté tel quel.</p>
                <a href="{{ route('admin.candidates.import.template', $target) }}" class="mt-3 inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    Modèle Excel (.xlsx)
                </a>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="font-medium text-gray-900"><span class="{{ $step }}">3</span> Importer le fichier rempli</p>
                <form method="POST" action="{{ route('admin.candidates.import.store') }}" enctype="multipart/form-data" class="mt-3 space-y-3"
                      @if ($resultsPublished) inert aria-disabled="true" style="opacity:.5" @endif>
                    @csrf
                    <input type="hidden" name="category" value="{{ $category }}">
                    @if ($isCouncil)
                        <input type="hidden" name="council_category" value="{{ $councilChoice }}">
                        <input type="hidden" name="list" value="{{ $listChoice }}">
                    @endif
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="file" name="file" required accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" aria-label="Fichier des candidats"
                               class="block min-w-0 flex-1 text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-gray-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-gray-700 file:ring-1 file:ring-gray-200 hover:file:bg-gray-100">
                        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-1.5 text-sm font-semibold text-white hover:bg-primary-800">Importer</button>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="publish" value="1" @checked(old('publish', true)) class="h-4 w-4 rounded border-gray-300 text-primary-700">
                        Publier les nouveaux candidats sur l’accueil
                    </label>
                    <p class="text-xs text-gray-500">Excel (.xlsx) ou CSV, 2 Mo max. Tout ou rien : à la moindre erreur, rien n’est enregistré et chaque ligne en cause est listée.</p>
                </form>
                @error('file')
                    <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-inset ring-red-200" role="alert">
                        <p class="font-semibold">{{ $message }}</p>
                        @if (session('importErrors'))
                            <ul class="mt-1 list-disc space-y-0.5 ps-5">@foreach (session('importErrors') as $importError)<li>{{ $importError }}</li>@endforeach</ul>
                        @endif
                    </div>
                @enderror
            </div>

            <div id="photos" class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="font-medium text-gray-900"><span class="{{ $step }}">4</span> Ajouter les photos en une fois</p>
                <p class="mt-1 text-xs text-gray-500">Un fichier ZIP d’images nommées par matricule (« 02007.jpg »), pour l’élection « {{ \App\Models\Candidate::CATEGORIES[$category]['label'] }} », toutes catégories et listes confondues.</p>
                <form method="POST" action="{{ route('admin.candidates.import.photos') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="category" value="{{ $category }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="file" name="photos" required accept=".zip,application/zip" aria-label="Fichier ZIP des photos"
                               class="block min-w-0 flex-1 text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-gray-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-gray-700 file:ring-1 file:ring-gray-200 hover:file:bg-gray-100">
                        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-1.5 text-sm font-semibold text-white hover:bg-primary-800">Importer les photos</button>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="replace" value="1" class="h-4 w-4 rounded border-gray-300 text-primary-700">
                        Remplacer les photos déjà en place
                    </label>
                    <p class="text-xs text-gray-500">JPG, PNG ou WebP, 5 Mo max par photo. Ce serveur accepte un envoi de {{ $uploadLimit }} au plus : au-delà, répartissez les photos en plusieurs ZIP. Les fichiers non reconnus sont ignorés et listés.</p>
                </form>
                @error('photos')
                    <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700 ring-1 ring-inset ring-red-200" role="alert">{{ $message }}</p>
                @enderror
                @if (session('photoIssues'))
                    <div class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200" role="status">
                        <p class="font-semibold">Fichiers ignorés</p>
                        <ul class="mt-1 list-disc space-y-0.5 ps-5">@foreach (session('photoIssues') as $issue)<li>{{ $issue }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        </section>

        <aside class="h-fit rounded-xl border border-gray-200 bg-white p-5 text-sm" aria-labelledby="columns-title">
            <h2 id="columns-title" class="font-semibold text-gray-900">Colonnes du fichier</h2>
            <dl class="mt-3 space-y-2.5">
                <div><dt class="font-medium text-gray-900">Matricule <span class="text-xs font-normal text-red-600">obligatoire</span></dt><dd class="text-xs text-gray-500">Identifie le candidat. Gardez la colonne au format texte pour conserver les zéros (« 02007 »).</dd></div>
                <div><dt class="font-medium text-gray-900">Nom <span class="text-xs font-normal text-red-600">obligatoire</span></dt><dd class="text-xs text-gray-500">En lettres latines.</dd></div>
                <div><dt class="font-medium text-gray-900">Nom en arabe</dt><dd class="text-xs text-gray-500">Facultatif.</dd></div>
                <div><dt class="font-medium text-gray-900">Date d’enregistrement</dt><dd class="text-xs text-gray-500">Inscription au Barreau, jj/mm/aaaa. Départage les égalités de voix.</dd></div>
                @if ($isCouncil)
                    <div><dt class="font-medium text-gray-900">Catégorie @if ($councilChoice === 'file')<span class="text-xs font-normal text-red-600">obligatoire</span>@else<span class="text-xs font-normal text-gray-500">facultative</span>@endif</dt>
                        <dd class="text-xs text-gray-500">@if ($councilChoice === 'file')Nom exact d’une catégorie du Conseil{{ $councilCategories->isNotEmpty() ? ' : '.$councilCategories->pluck('name_fr')->implode(', ') : '' }}.@else Choisie à l’écran ({{ $chosenCouncil?->name_fr }}) ; la colonne peut être absente.@endif</dd></div>
                    <div><dt class="font-medium text-gray-900">Liste <span class="text-xs font-normal text-gray-500">facultative</span></dt>
                        <dd class="text-xs text-gray-500">@if ($listChoice === 'file')« Liste générale » (si vide) ou « Liste des femmes ».@else Choisie à l’écran ({{ \App\Models\Candidate::LISTS[$listChoice] }}) ; la colonne peut être absente.@endif</dd></div>
                @endif
                <div><dt class="font-medium text-gray-900">N°</dt><dd class="text-xs text-gray-500">Numéro d’ordre sur le bulletin. Vide : le candidat garde le sien, ou passe à la suite de sa liste.</dd></div>
            </dl>
            <p class="mt-4 border-t border-gray-100 pt-3 text-xs text-gray-500">Un champ facultatif laissé vide n’efface pas la valeur déjà saisie.</p>
        </aside>
    </div>
@endsection
