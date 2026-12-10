@extends('admin.layout')

@section('title', 'Résultats du scrutin')

@section('content')
    @php $category = \App\Models\Candidate::CATEGORIES[$activeCategory]; @endphp

    <a href="{{ route('admin.candidates.index') }}" class="text-sm text-gray-500 hover:text-gray-900">← Candidats</a>

    <div class="mt-3 rounded-xl border border-gray-200 bg-white p-5">
        <h2 class="font-semibold text-gray-900">Résultats · {{ $category['label'] }}</h2>
        <p class="mt-1 text-sm text-gray-500">
            Saisissez les voix obtenues par chaque candidat publié et cochez les élus. La catégorie est celle choisie pour l’accueil.
            @if ($isPublished && $sectionOn && ! \App\Models\Candidate::resultsComplete())
                <span class="font-medium text-amber-700">Publiés, mais des voix manquent dans cette catégorie : l’accueil annonce le dépouillement tant qu’elles ne sont pas toutes saisies.</span>
            @elseif ($isPublished && $sectionOn)
                <span class="font-medium text-emerald-700">En ligne : les résultats sont affichés en tête de l’accueil.</span>
                <a href="{{ route('home') }}#resultats" target="_blank" rel="noopener" class="text-primary-700 hover:underline">Voir ↗</a>
            @elseif ($isPublished)
                <span class="font-medium text-amber-700">Publiés, mais la rubrique est désactivée : rien n’est affiché sur l’accueil.</span>
            @else
                <span class="font-medium text-gray-700">Non publiés : l’accueil ne les affiche pas.</span>
            @endif
        </p>
    </div>

    @if (session('warnings'))
        <div class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200" role="alert">
            <p class="font-semibold">Élus à vérifier</p>
            <ul class="mt-1 list-disc ps-5">@foreach (session('warnings') as $warning)<li>{{ $warning }}</li>@endforeach</ul>
        </div>
    @endif

    @error('action')
        <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-inset ring-red-200">{{ $message }}</p>
    @enderror

    @if ($results->isEmpty())
        <p class="mt-4 rounded-xl border border-gray-200 bg-white px-5 py-14 text-center text-gray-500">Aucun candidat publié dans cette catégorie.</p>
    @else
        {{-- Import des voix depuis Excel, après la fin du vote. --}}
        <section class="mt-4 rounded-xl border border-primary-200 bg-white p-5" aria-labelledby="import-title">
            <h2 id="import-title" class="font-semibold text-gray-900">Importer les voix depuis Excel</h2>
            <ol class="mt-3 grid gap-4 text-sm md:grid-cols-2">
                <li class="rounded-lg bg-gray-50 p-4">
                    <p class="font-medium text-gray-900"><span class="me-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-primary-700 text-xs font-bold text-white">1</span> Télécharger le modèle</p>
                    <p class="mt-1 text-xs text-gray-500">Un fichier Excel avec chaque candidat publié de « {{ $category['label'] }} » : matricule, catégorie, liste, n°, nom. Remplissez seulement la colonne « Voix ».</p>
                    <a href="{{ route('admin.candidates.results.template') }}" class="mt-3 inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                        Modèle Excel (.xlsx)
                    </a>
                </li>
                <li class="rounded-lg bg-gray-50 p-4">
                    <p class="font-medium text-gray-900"><span class="me-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-primary-700 text-xs font-bold text-white">2</span> Importer le fichier rempli</p>
                    @if ($isPublished)
                        <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-inset ring-amber-200">Les résultats sont en ligne : un import modifierait l’accueil sans relecture. Retirez-les d’abord de l’accueil (bouton en bas de page), importez, vérifiez, puis republiez.</p>
                    @endif
                    <form method="POST" action="{{ route('admin.candidates.results.import') }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap items-center gap-2" @if ($isPublished) inert aria-disabled="true" style="opacity:.5" @endif>
                        @csrf
                        <input type="file" name="file" required accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" aria-label="Fichier des voix"
                               class="block min-w-0 flex-1 text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-gray-700 file:ring-1 file:ring-gray-200 hover:file:bg-gray-100">
                        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-1.5 text-sm font-semibold text-white hover:bg-primary-800">Importer</button>
                    </form>
                    <p class="mt-2 text-xs text-gray-500">Excel (.xlsx) ou CSV, 2 Mo max. Tout ou rien : à la moindre erreur, rien n’est enregistré. L’import ne coche aucun élu et ne publie rien.</p>
                </li>
            </ol>
            @error('file')
                <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-inset ring-red-200" role="alert">
                    <p class="font-semibold">{{ $message }}</p>
                    @if (session('importErrors'))
                        <ul class="mt-1 list-disc space-y-0.5 ps-5">@foreach (session('importErrors') as $importError)<li>{{ $importError }}</li>@endforeach</ul>
                    @endif
                </div>
            @enderror
        </section>

        <h2 class="mt-8 font-semibold text-gray-900">Vérifier, cocher les élus et publier</h2>
        <form method="POST" action="{{ route('admin.candidates.results.save') }}" class="mt-4">
            @csrf @method('PUT')
            @if ($results->contains(fn ($deck) => $deck['seats_count']))
                <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 bg-white px-5 py-3">
                    <button type="button" data-propose-elected class="rounded-lg border border-primary-200 bg-primary-50 px-3 py-1.5 text-sm font-semibold text-primary-800 hover:bg-primary-100">Proposer les élus selon les voix</button>
                    <p class="text-xs text-gray-500">Coche, dans chaque catégorie, les candidats en tête jusqu’au nombre d’élus, en réservant d’abord les sièges des femmes aux mieux placées de la liste des femmes. À égalité de voix, l’inscription au Barreau la plus ancienne passe devant, puis le plus petit matricule. À vérifier avant d’enregistrer (règles particulières).
                        Les sièges réservés sont comptés sur la liste des femmes : une élue de la liste générale n’y entre pas.</p>
                </div>
            @endif
            @foreach ($results as $deck)
                <div data-res-deck data-seats="{{ $deck['seats_count'] }}" data-women-seats="{{ $deck['women_seats'] }}" class="mt-6 first:mt-0">
                <div class="mb-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                    @if ($results->count() > 1 || $deck['seats'])
                        <h3 class="flex items-center gap-2 font-semibold text-gray-900">
                            <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $deck['color'] }}" aria-hidden="true"></span>{{ $deck['label'] }}
                            @if ($deck['seats'])<span class="text-sm font-normal text-gray-500">· {{ $deck['seats'] }}</span>@endif
                        </h3>
                    @endif
                    @if ($deck['seats_count'])
                        {{-- Mis à jour en direct (app.js absent du back office : script en bas de page). --}}
                        <span data-res-tally class="rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset" aria-live="polite"></span>
                    @endif
                </div>
            @foreach ($deck['lists'] as $list => $candidates)
                <div class="mb-4 overflow-hidden rounded-xl border border-gray-200 bg-white">
                    @if ($deck['lists']->count() > 1)
                        <h4 class="border-b border-gray-100 bg-gray-50 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ \App\Models\Candidate::LISTS[$list] }}</h4>
                    @endif
                    {{-- Mobile : colonnes resserrées pour que « Élu(e) » reste visible ; défilement en dernier recours. --}}
                    <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="w-10 px-3 py-2 text-start font-medium sm:w-14 sm:px-5">N°</th>
                                <th class="px-3 py-2 text-start font-medium sm:px-5">Candidat</th>
                                <th class="w-24 px-2 py-2 text-start font-medium sm:w-40 sm:px-5">Voix</th>
                                <th class="w-14 px-3 py-2 text-center font-medium sm:w-24 sm:px-5 sm:text-start">Élu(e)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($candidates->sortBy('ballot_order') as $candidate)
                                <tr>
                                    <td class="px-3 py-2 font-mono font-semibold tabular-nums text-gray-700 sm:px-5">{{ $candidate->ballot_order }}</td>
                                    <td class="px-3 py-2 sm:px-5"><span class="font-medium text-gray-900">{{ $candidate->name_fr }}</span>@if ($candidate->matricule)<span class="block font-mono text-xs text-gray-500 sm:ms-2 sm:inline">{{ $candidate->matricule }}</span>@endif</td>
                                    <td class="px-2 py-2 sm:px-5">
                                        <input type="number" min="0" step="1" inputmode="numeric" name="votes[{{ $candidate->id }}]" data-votes data-order="{{ $candidate->ballot_order }}" data-seniority="{{ $candidate->seniorityKey() }}" data-matricule="{{ min($candidate->matriculeKey(), 2147483647) }}"
                                               value="{{ old('votes.'.$candidate->id, $candidate->votes) }}" aria-label="Voix de {{ $candidate->name_fr }}"
                                               class="w-20 rounded-lg border border-gray-200 px-2 py-1.5 text-sm tabular-nums sm:w-32 sm:px-3 focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                                        @error('votes.'.$candidate->id)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                    </td>
                                    <td class="px-3 py-2 text-center sm:px-5 sm:text-start">
                                        <input type="checkbox" name="elected[{{ $candidate->id }}]" value="1" @checked(old('elected.'.$candidate->id, $candidate->is_elected)) data-elected data-women="{{ $candidate->isWomenList() ? 1 : 0 }}"
                                               aria-label="{{ $candidate->name_fr }} élu(e)" class="h-5 w-5 rounded border-gray-300 text-primary-700 sm:h-4 sm:w-4">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            @endforeach
                </div>
            @endforeach

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" name="action" value="save" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Enregistrer</button>
                @if ($isPublished)
                    <button type="submit" name="action" value="unpublish" class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                            onclick="return confirm('Retirer les résultats de l’accueil ?')">Retirer de l’accueil</button>
                @else
                    <button type="submit" name="action" value="publish" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800"
                            onclick="return confirm('Publier ces résultats sur l’accueil ? Ils seront visibles de tous.')">Enregistrer et publier</button>
                @endif
                <p class="text-xs text-gray-500">La publication exige que les voix de chaque candidat soient saisies. Les résultats déjà en ligne sont mis à jour à chaque enregistrement.</p>
            </div>
        </form>
        <script>
            // Élus cochés / sièges de chaque catégorie, et proposition des élus selon les voix.
            (function () {
                var decks = document.querySelectorAll('[data-res-deck]');
                var rows = function (deck) {
                    return Array.prototype.map.call(deck.querySelectorAll('[data-elected]'), function (box) {
                        var votes = box.closest('tr').querySelector('[data-votes]');
                        return { box: box, women: box.dataset.women === '1', votes: votes.value === '' ? -1 : +votes.value, order: +votes.dataset.order, seniority: +votes.dataset.seniority, matricule: +votes.dataset.matricule };
                    });
                };
                var tally = function (deck) {
                    var badge = deck.querySelector('[data-res-tally]');
                    if (! badge) return;
                    var seats = +deck.dataset.seats, womenSeats = +deck.dataset.womenSeats || 0;
                    var list = rows(deck), elected = list.filter(function (r) { return r.box.checked; });
                    var women = elected.filter(function (r) { return r.women; }).length;
                    var ok = elected.length === seats && women >= womenSeats;
                    var idle = elected.length === 0; // rien de coché : neutre, pas encore une anomalie
                    badge.textContent = elected.length + ' élu' + (elected.length > 1 ? 's' : '') + ' coché' + (elected.length > 1 ? 's' : '') + ' sur ' + seats
                        + (womenSeats ? ' · ' + women + ' femme' + (women > 1 ? 's' : '') + ' pour ' + womenSeats + ' siège' + (womenSeats > 1 ? 's' : '') + ' réservé' + (womenSeats > 1 ? 's' : '') : '');
                    badge.className = 'rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ' + (ok ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : idle ? 'bg-gray-50 text-gray-600 ring-gray-200' : 'bg-amber-50 text-amber-800 ring-amber-200');
                };
                // Égalité de voix : inscription la plus ancienne, puis plus petit matricule (comme Candidate::tieBreak).
                var byVotes = function (a, b) { return b.votes - a.votes || a.seniority - b.seniority || a.matricule - b.matricule || a.order - b.order; };
                decks.forEach(function (deck) {
                    tally(deck);
                    // « change » seulement (case cochée, champ quitté) : pas d'annonce à chaque frappe.
                    deck.addEventListener('change', function () { tally(deck); });
                });
                var propose = document.querySelector('[data-propose-elected]');
                propose && propose.addEventListener('click', function () {
                    decks.forEach(function (deck) {
                        var seats = +deck.dataset.seats, womenSeats = Math.min(+deck.dataset.womenSeats || 0, seats);
                        if (! seats) return;
                        var all = rows(deck);
                        var list = all.filter(function (r) { return r.votes >= 0; });
                        var reserved = list.filter(function (r) { return r.women; }).sort(byVotes).slice(0, womenSeats);
                        var rest = list.filter(function (r) { return reserved.indexOf(r) < 0; }).sort(byVotes).slice(0, seats - reserved.length);
                        all.forEach(function (r) { r.box.checked = false; });
                        reserved.concat(rest).forEach(function (r) { r.box.checked = true; });
                        tally(deck);
                    });
                });
            })();
        </script>
    @endif

    @include('admin.candidates.partials.journal', ['title' => 'Journal du scrutin (candidats et résultats)'])
@endsection
