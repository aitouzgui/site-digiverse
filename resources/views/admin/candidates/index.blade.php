@extends('admin.layout')

@section('title', 'Candidats')

@use('App\Models\Candidate')
@php
    $input = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
    $activeLabel = Candidate::CATEGORIES[$activeCategory]['label'];
    $homeLink = [route('home').'#candidats', 'Voir sur l’accueil ↗', true];

    // État de la rubrique sur l'accueil : [ton, titre, détail, lien éventuel].
    [$tone, $stateTitle, $stateText, $stateLink] = match (true) {
        ! $sectionOn => ['gray', 'Rubrique désactivée', 'Les candidats ne sont pas affichés sur l’accueil.', null],
        Candidate::resultsPublished() && ! Candidate::resultsComplete() => ['amber', 'Résultats incomplets',
            "Des voix manquent pour « {$activeLabel} » : l’accueil annonce le dépouillement.", [route('admin.candidates.results'), 'Compléter les résultats']],
        Candidate::resultsVisible() => ['emerald', 'Résultats publiés', 'Ils remplacent les candidats en tête de l’accueil.', [route('home').'#resultats', 'Voir sur l’accueil ↗', true]],
        Candidate::resultsPending() => ['amber', 'Dépouillement annoncé', 'Le scrutin est passé : l’accueil annonce le dépouillement en attendant la publication des résultats.', [route('admin.candidates.results'), 'Saisir les résultats']],
        Candidate::electionIsOver() => ['gray', 'Rubrique masquée', 'Le scrutin du '.\Illuminate\Support\Carbon::parse($electionDate)->format('d/m/Y').' est passé. Changez ou videz la date pour la réafficher.', null],
        $published > 0 => ['emerald', 'Visible sur l’accueil', "{$activeLabel} · {$published} candidat".($published > 1 ? 's' : '').' publié'.($published > 1 ? 's' : '').'.', $homeLink],
        default => ['amber', 'Rubrique masquée', "Aucun candidat publié dans la catégorie « {$activeLabel} ».", [route('admin.candidates.create', ['category' => $activeCategory]), 'Ajouter un candidat']],
    };
    $toneClasses = [
        'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'amber'   => 'border-amber-200 bg-amber-50 text-amber-800',
        'gray'    => 'border-gray-200 bg-white text-gray-700',
    ][$tone];
    $dot = ['emerald' => 'bg-emerald-500', 'amber' => 'bg-amber-500', 'gray' => 'bg-gray-400'][$tone];
@endphp

@section('content')
    {{-- En-tête : contexte + actions --}}
    {{-- Les boutons restent groupés sur une ligne (« Nouveau candidat » à droite) ; le texte passe
         au-dessus tant que l'écran est trop étroit pour les deux côte à côte. --}}
    <div class="flex flex-col gap-3 2xl:flex-row 2xl:items-center 2xl:justify-between">
        <p class="min-w-0 text-sm text-gray-500">Élections du Barreau des avocats de Casablanca, organisées par {{ config('site.name') }}.</p>
        <div class="flex flex-wrap items-center gap-2 2xl:shrink-0 [&>a:last-child]:ms-auto 2xl:[&>a:last-child]:ms-0">
            <a href="{{ route('admin.council-categories.index') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
                Catégories du Conseil
                <span class="rounded-full bg-gray-200 px-1.5 text-xs tabular-nums text-gray-600">{{ $councilCategoriesCount }}</span>
            </a>
            <a href="{{ route('admin.candidates.import', ['category' => $category]) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v4h16v-4M12 4v12m0-12l-4 4m4-4l4 4"/></svg>
                Importer (Excel)
            </a>
            <a href="{{ route('admin.candidates.results') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V10m6 9V5m6 14v-6m4 6H2"/></svg>
                Résultats
            </a>
            <a href="{{ route('admin.candidates.create', array_filter(['category' => $category, 'council_category' => $councilFilter !== 'none' ? $councilFilter : null])) }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m8-8H4"/></svg>
                Nouveau candidat
            </a>
        </div>
    </div>

    {{-- État de la rubrique sur l'accueil --}}
    <div class="mt-5 flex flex-col gap-2 rounded-xl border px-5 py-4 sm:flex-row sm:items-center sm:justify-between {{ $toneClasses }}" role="status">
        <div class="flex items-start gap-3">
            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
            <div>
                <p class="font-semibold">{{ $stateTitle }}</p>
                <p class="text-sm opacity-90">{{ $stateText }}</p>
            </div>
        </div>
        @if ($stateLink)
            <a href="{{ $stateLink[0] }}" @if ($stateLink[2] ?? false) target="_blank" rel="noopener" @endif
               class="shrink-0 text-sm font-semibold underline-offset-2 hover:underline sm:ms-4">{{ $stateLink[1] }}</a>
        @endif
    </div>

    @if ($uncategorized)
        <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
            {{ $uncategorized }} candidat{{ $uncategorized > 1 ? 's' : '' }} du Conseil sans catégorie : ouvrez {{ $uncategorized > 1 ? 'leur fiche' : 'sa fiche' }} pour en attribuer une.
            @unless ($councilCategoriesCount)<a href="{{ route('admin.council-categories.index') }}" class="font-semibold underline">Créer les catégories du Conseil</a>@endunless
        </p>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        {{-- Liste des candidats --}}
        <section aria-labelledby="liste-title" class="min-w-0">
            <h2 id="liste-title" class="sr-only">Liste des candidats</h2>
            <div class="flex flex-col gap-3 2xl:flex-row 2xl:items-center 2xl:justify-between">
            <nav class="flex min-w-0 gap-1 overflow-x-auto" aria-label="Filtrer par catégorie">
                @foreach (['' => 'Toutes'] + collect(Candidate::CATEGORIES)->map(fn ($c) => $c['label'])->all() as $code => $label)
                    @php
                        $active = (string) $category === (string) $code;
                        $n = $code === '' ? $counts->sum('total') : (int) ($counts[$code]->total ?? 0);
                    @endphp
                    <a href="{{ route('admin.candidates.index', array_filter(['category' => $code, 'q' => $search])) }}" @if ($active) aria-current="page" @endif
                       @class([
                           'inline-flex items-center gap-2 whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium transition',
                           'bg-gray-900 text-white' => $active,
                           'text-gray-600 hover:bg-white hover:text-gray-900' => ! $active,
                       ])>
                        {{ $label }}
                        <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-white/20' => $active, 'bg-gray-200 text-gray-600' => ! $active])>{{ $n }}</span>
                    </a>
                @endforeach
            </nav>
                @include('admin.partials.search', ['placeholder' => 'Nom, matricule, n° d’ordre…', 'keep' => ['category', 'council_category']])
            </div>

            {{-- Conseil : une catégorie à la fois si besoin. --}}
            @if ($councilTabs->isNotEmpty())
                <nav class="mt-2 flex gap-1 overflow-x-auto border-s-2 border-gray-200 ps-3" aria-label="Filtrer par catégorie du Conseil">
                    @foreach (collect([['', 'Toutes les catégories', $councilTabs->sum('candidates_count') + $uncategorized]])
                        ->concat($councilTabs->map(fn ($c) => [(string) $c->id, $c->name_fr, $c->candidates_count]))
                        ->when($uncategorized, fn ($tabs) => $tabs->push(['none', 'Sans catégorie', $uncategorized])) as [$value, $label, $n])
                        @php $active = (string) $councilFilter === $value; @endphp
                        <a href="{{ route('admin.candidates.index', array_filter(['category' => 'conseil', 'council_category' => $value, 'q' => $search])) }}" @if ($active) aria-current="page" @endif
                           @class([
                               'inline-flex items-center gap-1.5 whitespace-nowrap rounded-md px-2.5 py-1 text-xs font-medium transition',
                               'bg-primary-50 text-primary-800 ring-1 ring-inset ring-primary-200' => $active,
                               'text-gray-600 hover:bg-white hover:text-gray-900' => ! $active,
                               'text-amber-700' => $value === 'none' && ! $active,
                           ])>{{ $label }} <span class="tabular-nums text-gray-500">{{ $n }}</span></a>
                    @endforeach
                </nav>
            @endif

            @error('bulk')
                <p class="mt-3 rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-inset ring-red-200" role="alert">{{ $message }}</p>
            @enderror
            {{-- Publication en masse : cocher des candidats, puis Publier / Masquer. --}}
            <form method="POST" action="{{ route('admin.candidates.bulk') }}" id="bulk-form" data-bulk>
                @csrf
            <div class="mt-3 overflow-hidden rounded-xl border border-gray-200 bg-white">
                @if ($candidates->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 px-5 py-2.5 text-sm">
                        <span class="text-gray-500" data-bulk-count aria-live="polite">Cochez des candidats pour les publier ou les masquer.</span>
                        <span class="ms-auto flex gap-2">
                            <button type="submit" name="action" value="publish" data-bulk-action disabled class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-40">Publier la sélection</button>
                            <button type="submit" name="action" value="hide" data-bulk-action disabled class="rounded-lg border border-gray-200 bg-white px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40">Masquer la sélection</button>
                        </span>
                    </div>
                @endif
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="w-10 py-3 ps-5"><input type="checkbox" data-bulk-all aria-label="Tout sélectionner" class="h-4 w-4 rounded border-gray-300 text-primary-700"></th>
                                <th class="w-14 px-5 py-3 text-start font-medium">N°</th>
                                <th class="px-5 py-3 text-start font-medium">Candidat</th>
                                <th class="px-5 py-3 text-start font-medium">État</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @php $group = null; @endphp
                            @forelse ($candidates as $candidate)
                                {{-- Une ligne de titre par catégorie et par liste (ordre du bulletin). --}}
                                @if ($group !== $candidate->category.'|'.$candidate->council_category_id.'|'.$candidate->list)
                                    @php
                                        $newCouncilCategory = ! str_starts_with((string) $group, $candidate->category.'|'.$candidate->council_category_id.'|');
                                        $group = $candidate->category.'|'.$candidate->council_category_id.'|'.$candidate->list;
                                    @endphp
                                    <tr class="bg-gray-50/70" @if ($newCouncilCategory && $candidate->council_category_id) id="cat-{{ $candidate->council_category_id }}" @endif>
                                        <th colspan="4" scope="colgroup" class="px-5 py-2 text-start text-xs font-semibold text-gray-600">
                                            <span class="me-1.5 inline-block h-2 w-2 rounded-full align-middle" style="background: {{ $candidate->isWomenList() ? '#ec4899' : (Candidate::CATEGORIES[$candidate->category]['color'] ?? '#9ca3af') }}" aria-hidden="true"></span>
                                            {{ $candidate->categoryLabel().($candidate->category === 'conseil' && ! $candidate->council_category_id ? ' · sans catégorie' : '').' · '.(Candidate::LISTS[$candidate->list] ?? $candidate->list) }}
                                            @if ($candidate->councilCategory?->seats && $newCouncilCategory)<span class="ms-2 font-normal text-gray-500">{{ $candidate->councilCategory->seats }} élu{{ $candidate->councilCategory->seats > 1 ? 's' : '' }}</span>@endif
                                        </th>
                                    </tr>
                                @endif
                                <tr class="relative hover:bg-gray-50">
                                    <td class="relative z-10 py-3 ps-5"><input type="checkbox" name="ids[]" value="{{ $candidate->id }}" data-bulk-item aria-label="Sélectionner {{ $candidate->name_fr }}" class="h-4 w-4 rounded border-gray-300 text-primary-700"></td>
                                    <td class="px-5 py-3 font-mono font-semibold tabular-nums text-gray-700">{{ $candidate->ballot_order }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            @if ($candidate->photoUrl())
                                                <img src="{{ $candidate->photoUrl() }}" alt="" class="h-10 w-10 rounded-full object-cover">
                                            @else
                                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-500">{{ $candidate->initials() }}</span>
                                            @endif
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.candidates.edit', $candidate) }}" class="font-medium text-gray-900 after:absolute after:inset-0">{{ $candidate->name_fr }}</a>
                                                @if ($candidate->name_ar)<p class="text-xs text-gray-500" dir="rtl">{{ $candidate->name_ar }}</p>@endif
                                                @if ($candidate->matricule)
                                                    <p class="font-mono text-xs text-gray-500">Matricule {{ $candidate->matricule }}@if ($candidate->registered_at) · inscrit le {{ $candidate->registered_at->format('d/m/Y') }}@endif</p>
                                                @else
                                                    <p class="text-xs font-medium text-amber-700">Matricule manquant</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        @if ($candidate->is_published)
                                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">Publié</span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-200">Masqué</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-14 text-center text-gray-500">
                                    @if (filled($search))
                                        Aucun candidat ne correspond à « {{ $search }} ».
                                        <a href="{{ route('admin.candidates.index', array_filter(['category' => $category, 'council_category' => $councilFilter])) }}" class="font-medium text-primary-700 hover:underline">Effacer la recherche</a>
                                    @else
                                        Aucun candidat pour le moment.
                                        <a href="{{ route('admin.candidates.create', array_filter(['category' => $category])) }}" class="font-medium text-primary-700 hover:underline">Ajouter le premier candidat</a>
                                    @endif
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            </form>
            <script @nonce>
                (function () {
                    var form = document.querySelector('[data-bulk]');
                    if (! form) return;
                    var items = form.querySelectorAll('[data-bulk-item]'), all = form.querySelector('[data-bulk-all]');
                    var update = function () {
                        var n = form.querySelectorAll('[data-bulk-item]:checked').length;
                        form.querySelectorAll('[data-bulk-action]').forEach(function (b) { b.disabled = n === 0; });
                        form.querySelector('[data-bulk-count]').textContent = n ? n + ' candidat' + (n > 1 ? 's' : '') + ' sélectionné' + (n > 1 ? 's' : '') : 'Cochez des candidats pour les publier ou les masquer.';
                        if (all) { all.checked = n > 0 && n === items.length; all.indeterminate = n > 0 && n < items.length; }
                    };
                    items.forEach(function (i) { i.addEventListener('change', update); });
                    all && all.addEventListener('change', function () { items.forEach(function (i) { i.checked = all.checked; }); update(); });
                })();
            </script>
            <p class="mt-3 text-xs text-gray-500">Le numéro d’ordre est celui du bulletin : il fixe l’ordre de présentation sur l’accueil, dans chaque catégorie et chaque liste.</p>
        </section>

        {{-- Réglages de la rubrique sur l'accueil --}}
        <aside aria-labelledby="reglages-title" class="lg:sticky lg:top-24">
            <form method="POST" action="{{ route('admin.candidates.settings') }}" class="space-y-5 rounded-xl border border-gray-200 bg-white p-5">
                @csrf @method('PUT')
                <div>
                    <h2 id="reglages-title" class="font-semibold text-gray-900">Affichage sur l’accueil</h2>
                    <p class="mt-1 text-xs text-gray-500">Une seule catégorie est présentée à la fois.</p>
                </div>

                <label class="flex items-center justify-between gap-3 text-sm font-medium text-gray-700">
                    Afficher la rubrique
                    <input type="hidden" name="section_enabled" value="0">
                    <input type="checkbox" name="section_enabled" value="1" @checked($sectionOn) class="h-4 w-4 rounded border-gray-300 text-primary-700">
                </label>

                <fieldset>
                    <legend class="mb-1.5 text-xs font-medium text-gray-600">Catégorie affichée</legend>
                    <div class="grid gap-1 rounded-lg bg-gray-100 p-1">
                        @foreach (Candidate::CATEGORIES as $code => $cat)
                            <label class="flex cursor-pointer items-center justify-between gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 has-checked:bg-white has-checked:text-primary-800 has-checked:shadow-sm has-focus-visible:ring-2 has-focus-visible:ring-primary-300">
                                <span><input type="radio" name="category" value="{{ $code }}" @checked($activeCategory === $code) class="sr-only">{{ $cat['label'] }}</span>
                                <span class="text-xs font-normal tabular-nums text-gray-500">{{ (int) ($counts[$code]->published ?? 0) }} publié{{ ($counts[$code]->published ?? 0) > 1 ? 's' : '' }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <label for="view" class="mb-1.5 block text-xs font-medium text-gray-600">Présentation par défaut</label>
                    <select id="view" name="view" class="{{ $input }}">
                        @foreach (Candidate::VIEWS as $code => $label)
                            <option value="{{ $code }}" @selected(Candidate::defaultView() === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Le visiteur peut changer de présentation ; son choix est mémorisé.</p>
                </div>

                <div>
                    <label for="election_date" class="mb-1.5 block text-xs font-medium text-gray-600">Date du scrutin</label>
                    <input id="election_date" name="election_date" type="date" value="{{ $electionDate }}" class="{{ $input }}">
                    <p class="mt-1 text-xs text-gray-500">Le lendemain, l’accueil annonce le dépouillement.</p>
                </div>

                <div>
                    <label for="tally_url" class="mb-1.5 block text-xs font-medium text-gray-600">Lien « Suivez le dépouillement de votre candidat »</label>
                    <input id="tally_url" name="tally_url" type="url" value="{{ old('tally_url', $tallyUrl) }}" placeholder="https://…" class="{{ $input }}">
                    <p class="mt-1 text-xs text-gray-500">Affiché en évidence à côté du choix de présentation des candidats. Vide : le lien n’apparaît pas.</p>
                </div>

                <button type="submit" class="w-full rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer l’affichage</button>
            </form>
        </aside>
    </div>
    @include('admin.candidates.partials.journal', ['title' => 'Journal des candidats (15 dernières opérations)'])
@endsection
