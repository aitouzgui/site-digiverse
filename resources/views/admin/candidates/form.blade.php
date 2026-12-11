@extends('admin.layout')

@section('title', $candidate->exists ? 'Modifier le candidat' : 'Nouveau candidat')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $label = 'mb-1.5 block text-sm font-medium text-gray-700';
    @endphp

    <a href="{{ route('admin.candidates.index') }}" class="text-sm text-gray-500 hover:text-gray-900">← Candidats</a>

    @php $locked = \App\Http\Controllers\Admin\CandidateController::lockedByResults($candidate->category ?? ''); @endphp
    @error('results')
        <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-inset ring-red-200" role="alert">{{ $message }}</p>
    @else
        @if ($locked)
            <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
                Résultats en ligne pour cette élection : vous pouvez corriger le nom, la photo ou la devise, mais pas ajouter, masquer, déplacer ni supprimer un candidat.
                <a href="{{ route('admin.candidates.results') }}" class="font-semibold underline">Écran Résultats</a>
            </p>
        @endif
    @enderror

    <form method="POST" enctype="multipart/form-data"
          action="{{ $candidate->exists ? route('admin.candidates.update', $candidate) : route('admin.candidates.store') }}"
          class="mt-4 grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @if ($candidate->exists) @method('PUT') @endif

        <div class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 xl:col-span-2">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name_fr" class="{{ $label }}">Nom (lettres latines)</label>
                    <input id="name_fr" name="name_fr" value="{{ old('name_fr', $candidate->name_fr) }}" required maxlength="255" class="{{ $input }} font-semibold">
                    @error('name_fr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="name_ar" class="{{ $label }}">الاسم بالعربية <span class="font-normal text-gray-500">(facultatif)</span></label>
                    <input id="name_ar" name="name_ar" value="{{ old('name_ar', $candidate->name_ar) }}" maxlength="255" dir="rtl" class="{{ $input }} font-semibold">
                    @error('name_ar') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="-mt-2 text-xs text-gray-500">Le nom est affiché dans la langue de la page ; l’autre écriture apparaît en dessous.</p>

            <div class="sm:w-1/2 sm:pe-2.5">
                <label for="matricule" class="{{ $label }}">Matricule</label>
                <input id="matricule" name="matricule" value="{{ old('matricule', $candidate->matricule) }}" required maxlength="20" autocomplete="off" spellcheck="false" class="{{ $input }} font-mono tabular-nums">
                <p class="mt-1 text-xs text-gray-500">Numéro d’inscription au Barreau, tel quel (zéros compris). Il sert à reconnaître le candidat dans le fichier des voix.</p>
                @error('matricule') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="slogan_fr" class="{{ $label }}">Devise / engagement <span class="font-normal text-gray-500">(facultatif, 160 car.)</span></label>
                    <input id="slogan_fr" name="slogan_fr" value="{{ old('slogan_fr', $candidate->slogan_fr) }}" maxlength="160" class="{{ $input }}">
                    @error('slogan_fr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="slogan_ar" class="{{ $label }}">الشعار بالعربية <span class="font-normal text-gray-500">(facultatif)</span></label>
                    <input id="slogan_ar" name="slogan_ar" value="{{ old('slogan_ar', $candidate->slogan_ar) }}" maxlength="160" dir="rtl" class="{{ $input }}">
                    @error('slogan_ar') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <span class="{{ $label }}">Photo</span>
                <div class="flex items-center gap-4">
                    @if ($candidate->photoUrl())
                        <img src="{{ $candidate->photoUrl() }}" alt="" class="h-24 w-20 rounded-lg object-cover ring-1 ring-gray-200">
                    @else
                        <span class="flex h-24 w-20 items-center justify-center rounded-lg bg-gray-100 text-lg font-bold text-gray-400">{{ $candidate->exists ? $candidate->initials() : '?' }}</span>
                    @endif
                    <div class="space-y-2 text-sm">
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
                        @if ($candidate->photo_path)
                            <label class="flex items-center gap-2 text-gray-600"><input type="checkbox" name="remove_photo" value="1" class="rounded border-gray-300"> Retirer la photo</label>
                        @endif
                        <p class="text-xs text-gray-500">Portrait vertical (format 4:5 idéal), JPG, PNG ou WebP, 3 Mo max. Sans photo, les initiales sont affichées.</p>
                    </div>
                </div>
                @error('photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="space-y-6">
            <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="font-semibold text-gray-900">Candidature</h2>
                <div>
                    <label for="category" class="{{ $label }}">Catégorie</label>
                    <select id="category" name="category" class="{{ $input }}">
                        @foreach (\App\Models\Candidate::CATEGORIES as $code => $cat)
                            <option value="{{ $code }}" @selected(old('category', $candidate->category) === $code)>{{ $cat['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- Le Conseil est élu par catégories ; masqué pour le bâtonnier. --}}
                <div data-council-only>
                    <label for="council_category_id" class="{{ $label }}">Catégorie du Conseil</label>
                    @if ($councilCategories->isEmpty())
                        <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-inset ring-amber-200">
                            Aucune catégorie du Conseil. <a href="{{ route('admin.council-categories.index') }}" class="font-semibold underline">Créez-les d’abord</a>, puis ajoutez leurs candidats.
                        </p>
                    @else
                        <select id="council_category_id" name="council_category_id" class="{{ $input }}">
                            <option value="">— Choisir —</option>
                            @foreach ($councilCategories as $councilCategory)
                                <option value="{{ $councilCategory->id }}" @selected((int) old('council_category_id', $candidate->council_category_id) === $councilCategory->id)>
                                    {{ $councilCategory->name_fr }}@if ($councilCategory->seats) · {{ $councilCategory->seats }} élu{{ $councilCategory->seats > 1 ? 's' : '' }}@endif
                                </option>
                            @endforeach
                        </select>
                    @endif
                    @error('council_category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div data-council-only>
                    <label for="list" class="{{ $label }}">Liste</label>
                    <select id="list" name="list" class="{{ $input }}">
                        @foreach (\App\Models\Candidate::LISTS as $code => $name)
                            <option value="{{ $code }}" @selected(old('list', $candidate->list) === $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">La liste des femmes ne concerne que le Conseil de l’Ordre. Le n° d’ordre proposé suit la liste choisie.</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ballot_order" class="{{ $label }}">N° d’ordre</label>
                        <input id="ballot_order" name="ballot_order" type="number" min="1" max="999" required value="{{ old('ballot_order', $candidate->ballot_order) }}" class="{{ $input }} tabular-nums">
                        @error('ballot_order') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="registered_at" class="{{ $label }}">Date d’enregistrement <span class="font-normal text-gray-500">(inscription au Barreau)</span></label>
                    <input id="registered_at" name="registered_at" type="date" min="1950-01-01" max="{{ now()->toDateString() }}" value="{{ old('registered_at', $candidate->registered_at?->toDateString()) }}" class="{{ $input }} tabular-nums">
                    <p class="mt-1 text-xs text-gray-500">Départage les égalités de voix : la plus ancienne passe devant, puis le plus petit matricule.@if (! $candidate->registered_at && $candidate->bar_since) Année saisie auparavant : {{ $candidate->bar_since }}.@endif</p>
                    @error('registered_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $candidate->is_published)) class="h-4 w-4 rounded border-gray-300 text-primary-700">
                    Publié sur l’accueil
                </label>
                <button type="submit" class="w-full rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer</button>
            </section>
        </div>
    </form>
    <script @nonce>
        // Catégorie du Conseil et liste : sans objet pour le bâtonnier (élu seul, liste unique).
        (function () {
            var stage = document.getElementById('category');
            var council = document.getElementById('council_category_id');
            var list = document.getElementById('list');
            var order = document.getElementById('ballot_order');
            // Prochain numéro libre de chaque liste ; proposé quand la liste visée change.
            var next = @json($nextNumbers);
            var key = function () {
                var isCouncil = stage.value === 'conseil';
                return stage.value + '|' + (isCouncil && council ? council.value : '') + '|' + (isCouncil ? list.value : 'general');
            };
            var initialKey = key(), initialOrder = order.value;
            var sync = function () {
                var isCouncil = stage.value === 'conseil';
                document.querySelectorAll('[data-council-only]').forEach(function (el) { el.hidden = ! isCouncil; });
            };
            var renumber = function () {
                order.value = key() === initialKey ? initialOrder : (next[key()] || 1);
            };
            [stage, council, list].forEach(function (el) { el && el.addEventListener('change', function () { sync(); renumber(); }); });
            sync();
        })();
    </script>

    @if ($candidate->exists)
        <form method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}" data-confirm="Supprimer définitivement ce candidat et sa photo ?" class="mt-6">
            @csrf @method('DELETE')
            <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700 disabled:cursor-not-allowed disabled:text-gray-400" @disabled($locked)
                    @if ($locked) title="Résultats en ligne : retirez-les d’abord de l’accueil." @endif>Supprimer le candidat</button>
            @error('delete') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
        </form>
    @endif
@endsection
