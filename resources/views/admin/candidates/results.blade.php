@extends('admin.layout')

@section('title', 'Résultats du scrutin')

@section('content')
    @php
        $category = \App\Models\Candidate::CATEGORIES[$activeCategory];
        $canManage = auth()->user()->can('manage-results');
    @endphp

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

    @if (! $canManage && auth()->user()->can_manage_results)
        <p class="mt-4 flex items-start gap-2 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-200" role="status">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 118 0v4"/></svg>
            <span><strong class="font-semibold">Double authentification requise.</strong> Vous avez le droit de saisir et publier les résultats, mais il ne s’applique qu’une fois la double authentification activée. <a href="{{ route('admin.profile.edit') }}#double-authentification" class="font-medium underline">L’activer depuis Mon profil</a></span>
        </p>
    @elseif (! $canManage)
        <p class="mt-4 flex items-start gap-2 rounded-lg bg-gray-100 px-4 py-3 text-sm text-gray-700 ring-1 ring-inset ring-gray-200" role="status">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 118 0v4"/></svg>
            <span><strong class="font-semibold">Lecture seule.</strong> Seuls les administrateurs désignés peuvent saisir, importer et publier les résultats. Ce droit s’accorde depuis la page Administrateurs.</span>
        </p>
    @endif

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
        @if ($canManage)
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
        @endif

        <h2 class="mt-8 font-semibold text-gray-900">{{ $canManage ? 'Vérifier, cocher les élus et publier' : 'Voix et élus' }}</h2>
        <form method="POST" action="{{ route('admin.candidates.results.save') }}" class="mt-4">
            @csrf @method('PUT')
            @if ($canManage && $results->contains(fn ($deck) => $deck['seats_count']))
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
                    <table class="min-w-full text-sm" data-sortable>
                        <thead class="text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                {{-- Tri en direct dans la page : les voix saisies et non enregistrées sont conservées. --}}
                                @foreach ([
                                    ['order', 'N°', 'w-10 px-3 sm:w-14 sm:px-5', 'asc'],
                                    ['name', 'Candidat', 'px-3 sm:px-5', 'asc'],
                                    ['votes', 'Voix', 'w-24 px-2 sm:w-40 sm:px-5', 'desc'],
                                    ['elected', 'Élu(e)', 'w-14 px-3 text-center sm:w-24 sm:px-5 sm:text-start', 'desc'],
                                ] as [$key, $label, $cls, $first])
                                    <th scope="col" class="{{ str_contains($cls, 'text-center') ? '' : 'text-start' }} {{ $cls }} py-2 font-medium" @if ($key === 'order') aria-sort="ascending" @endif>
                                        <button type="button" data-sort-key="{{ $key }}" data-sort-first="{{ $first }}"
                                                class="group inline-flex items-center gap-1 uppercase tracking-wide hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-300 rounded">
                                            {{ $label }}
                                            <svg data-sort-icon class="hidden h-3.5 w-3.5 text-gray-300 group-hover:text-gray-500 sm:block" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4M16 15l-4 4-4-4"/></svg>
                                        </button>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($candidates->sortBy('ballot_order') as $candidate)
                                <tr data-name="{{ $candidate->name_fr }}">
                                    <td class="px-3 py-2 font-mono font-semibold tabular-nums text-gray-700 sm:px-5">{{ $candidate->ballot_order }}</td>
                                    <td class="px-3 py-2 sm:px-5"><span class="font-medium text-gray-900">{{ $candidate->name_fr }}</span>@if ($candidate->matricule)<span class="block font-mono text-xs text-gray-500 sm:ms-2 sm:inline">{{ $candidate->matricule }}</span>@endif</td>
                                    <td class="px-2 py-2 sm:px-5">
                                        <input type="number" min="0" step="1" inputmode="numeric" name="votes[{{ $candidate->id }}]" data-votes data-order="{{ $candidate->ballot_order }}" data-seniority="{{ $candidate->seniorityKey() }}" data-matricule="{{ min($candidate->matriculeKey(), 2147483647) }}"
                                               value="{{ old('votes.'.$candidate->id, $candidate->votes) }}" aria-label="Voix de {{ $candidate->name_fr }}" @disabled(! $canManage)
                                               class="w-20 rounded-lg border border-gray-200 px-2 py-1.5 text-sm tabular-nums sm:w-32 sm:px-3 focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                                        @error('votes.'.$candidate->id)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                    </td>
                                    <td class="px-3 py-2 text-center sm:px-5 sm:text-start">
                                        <input type="checkbox" name="elected[{{ $candidate->id }}]" value="1" @checked(old('elected.'.$candidate->id, $candidate->is_elected)) data-elected data-women="{{ $candidate->isWomenList() ? 1 : 0 }}"
                                               aria-label="{{ $candidate->name_fr }} élu(e)" @disabled(! $canManage) class="h-5 w-5 rounded border-gray-300 text-primary-700 sm:h-4 sm:w-4">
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

            @if ($canManage)
            {{-- Publier / retirer : mot de passe redemandé (vérifié côté serveur, refus consigné au journal). --}}
            <div class="mb-3 max-w-sm">
                <label for="results-password" class="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-gray-700">
                    <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 118 0v4"/></svg>
                    Votre mot de passe, pour {{ $isPublished ? 'retirer' : 'publier' }}
                </label>
                <input id="results-password" name="password" type="password" autocomplete="off" data-results-password
                       aria-describedby="results-password-help" @error('password') aria-invalid="true" @enderror
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200 aria-invalid:border-red-300">
                @error('password')<p class="mt-1 text-xs font-medium text-red-600" role="alert">{{ $message }}</p>@enderror
                <p id="results-password-help" class="mt-1 text-xs text-gray-500">Inutile pour un simple enregistrement.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" name="action" value="save" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Enregistrer</button>
                @if ($isPublished)
                    <button type="submit" name="action" value="unpublish" data-needs-password="Retirer les résultats de l’accueil ?" class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Retirer de l’accueil</button>
                @else
                    <button type="submit" name="action" value="publish" data-needs-password="Publier ces résultats sur l’accueil ? Ils seront visibles de tous." class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer et publier</button>
                @endif
                <p class="text-xs text-gray-500">La publication exige que les voix de chaque candidat soient saisies. Les résultats déjà en ligne sont mis à jour à chaque enregistrement.</p>
            </div>
            @endif
        </form>
        <script @nonce>
            // Publier / retirer : mot de passe saisi, puis confirmation.
            document.querySelectorAll('[data-needs-password]').forEach(function (button) {
                button.addEventListener('click', function (event) {
                    var field = document.querySelector('[data-results-password]');
                    if (field && field.value === '') {
                        event.preventDefault();
                        field.setAttribute('aria-invalid', 'true');
                        field.focus();
                        return;
                    }
                    if (! confirm(button.dataset.needsPassword)) event.preventDefault();
                });
            });

            // Tri des colonnes, tableau par tableau. 1er clic : N° et nom croissants, voix et élus
            // d'abord les plus hauts ; clic suivant : sens inverse. Voix vides toujours en bas.
            (function () {
                var value = function (tr, key) {
                    if (key === 'order') return +tr.querySelector('[data-votes]').dataset.order;
                    if (key === 'name') return tr.dataset.name;
                    if (key === 'votes') { var v = tr.querySelector('[data-votes]').value; return v === '' ? null : +v; }
                    return tr.querySelector('[data-elected]').checked ? 1 : 0;
                };
                document.querySelectorAll('[data-sortable]').forEach(function (table) {
                    var buttons = table.querySelectorAll('[data-sort-key]'), current = { key: 'order', dir: 'asc' };
                    var paint = function () {
                        buttons.forEach(function (b) {
                            var on = b.dataset.sortKey === current.key, th = b.closest('th'), icon = b.querySelector('[data-sort-icon] path');
                            on ? th.setAttribute('aria-sort', current.dir === 'asc' ? 'ascending' : 'descending') : th.removeAttribute('aria-sort');
                            var svg = b.querySelector('[data-sort-icon]');
                            svg.classList.toggle('text-primary-700', on);
                            svg.classList.toggle('text-gray-300', ! on);
                            // Mobile : seule la colonne triée garde son icône, pour que « Élu(e) » reste visible.
                            svg.classList.toggle('hidden', ! on);
                            icon.setAttribute('d', ! on ? 'M8 9l4-4 4 4M16 15l-4 4-4-4' : current.dir === 'asc' ? 'M8 14l4-4 4 4' : 'M16 10l-4 4-4-4');
                        });
                    };
                    buttons.forEach(function (b) {
                        b.addEventListener('click', function () {
                            var key = b.dataset.sortKey;
                            current = { key: key, dir: current.key === key ? (current.dir === 'asc' ? 'desc' : 'asc') : b.dataset.sortFirst };
                            var tbody = table.tBodies[0], sign = current.dir === 'asc' ? 1 : -1;
                            Array.prototype.slice.call(tbody.rows).sort(function (a, c) {
                                var x = value(a, key), y = value(c, key);
                                if (x === null || y === null) return x === y ? 0 : x === null ? 1 : -1;
                                var cmp = typeof x === 'string' ? x.localeCompare(y, 'fr') : x - y;
                                return sign * cmp || value(a, 'order') - value(c, 'order');
                            }).forEach(function (tr) { tbody.appendChild(tr); });
                            paint();
                        });
                    });
                    paint();
                });
            })();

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
