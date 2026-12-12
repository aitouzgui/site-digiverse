{{--
    Suivi du dépouillement : le visiteur choisit UN candidat et compte ses voix pendant la lecture
    des bulletins. Le décompte reste dans le navigateur (localStorage) : rien n'est envoyé au
    serveur, rien n'est publié, et les voix officielles (back office) ne sont jamais affichées.
    $decks : Candidate::grouped() (bâtonnier, ou une catégorie du Conseil par deck).
--}}
@extends('layouts.site')

@section('title', __('Suivre le dépouillement'))
@section('no_floating', '1')
@section('description', __('Comptez les voix de votre candidat pendant le dépouillement. Décompte personnel, gardé sur votre appareil.'))

@push('head')
    <meta name="robots" content="noindex, follow">
@endpush

@section('content')
    @include('partials.page-hero', [
        'crumbs'  => [[__('Accueil'), Locales::route('home')], [__('Suivre le dépouillement'), null]],
        'eyebrow' => view('partials.icon', ['name' => 'vote', 'class' => 'w-4 h-4'])->render().' '.e(__('Élections · Barreau des avocats de Casablanca')),
        'title'   => __('Suivez les voix de votre candidat'),
        'lead'    => __('Choisissez votre candidat, puis ajoutez une voix à chaque bulletin lu en sa faveur.'),
        'compact' => true,
    ])

    <section class="mx-auto max-w-3xl px-4 py-8 sm:px-8 lg:py-16" data-counter>
        {{-- Étape 1 : choix du candidat --}}
        <div data-step="pick">
        <p class="flex items-start gap-2.5 rounded-[14px] border border-line bg-paper-2 px-3.5 py-2.5 text-xs text-muted sm:text-sm" role="note">
            <span class="mt-0.5 shrink-0 text-action">@include('partials.icon', ['name' => 'lock', 'class' => 'w-4 h-4'])</span>
            <span>{{ __('Décompte personnel et non officiel : il reste sur cet appareil, n’est envoyé à personne et n’est pas publié. Seuls les résultats proclamés font foi.') }}</span>
        </p>

            <h2 class="mt-6 font-display text-xl font-bold text-text sm:mt-8 sm:text-2xl">{{ __('1. Choisissez votre candidat') }}</h2>
            <label for="counter-search" class="sr-only">{{ __('Rechercher un candidat') }}</label>
            <input id="counter-search" type="search" data-search autocomplete="off"
                   placeholder="{{ __('Nom ou numéro sur le bulletin') }}"
                   class="mt-3 h-12 w-full rounded-md border border-line bg-paper-2 px-4 text-base text-text outline-none focus:border-action focus:ring-2 focus:ring-action/30">

            @foreach ($decks as $deck)
                <div class="mt-4 sm:mt-8" data-deck>
                    @if ($decks->count() > 1 || $deck['seats'])
                        <h3 class="flex items-center gap-2 font-display text-lg font-semibold text-text">
                            <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $deck['color'] }}" aria-hidden="true"></span>{{ $deck['label'] }}
                        </h3>
                    @endif
                    @foreach ($deck['lists'] as $list => $candidates)
                        @if ($deck['lists']->count() > 1 || $list === 'women')
                            <p class="mt-4 text-xs font-semibold uppercase tracking-[.14em] {{ $list === 'women' ? 'text-pink-600' : 'text-muted' }}">{{ __(\App\Models\Candidate::LISTS[$list]) }}</p>
                        @endif
                        <ul class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($candidates as $candidate)
                                <li class="min-w-0">
                                    <button type="button" data-candidate="{{ $candidate->id }}"
                                            data-name="{{ $candidate->displayName() }}"
                                            data-other="{{ $candidate->otherName() }}"
                                            data-number="{{ $candidate->ballot_order }}"
                                            data-label="{{ $candidate->categoryLabel().($deck['lists']->count() > 1 || $list === 'women' ? ' · '.__(\App\Models\Candidate::LISTS[$list]) : '') }}"
                                            data-photo="{{ $candidate->photoUrl() }}"
                                            data-initials="{{ $candidate->initials() }}"
                                            data-color="{{ $candidate->color() }}"
                                            data-search-text="{{ mb_strtolower($candidate->name_fr.' '.$candidate->name_ar) }}"
                                            class="flex w-full items-center gap-3 rounded-[14px] border border-line bg-white p-3 text-start transition hover:border-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-signal">
                                        <span class="mono flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white" style="background: {{ $candidate->color() }}" dir="ltr">{{ $candidate->ballot_order }}</span>
                                        @if ($candidate->photoUrl())
                                            <img src="{{ $candidate->photoUrl() }}" alt="" loading="lazy" class="h-11 w-11 shrink-0 rounded-full object-cover">
                                        @else
                                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-paper-2 text-sm font-bold text-muted" dir="ltr">{{ $candidate->initials() }}</span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold text-text">{{ $candidate->displayName() }}</span>
                                            @if ($candidate->otherName())
                                                <span class="block truncate text-sm text-muted">{{ $candidate->otherName() }}</span>
                                            @endif
                                        </span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            @endforeach
            <p data-no-match hidden class="mt-8 text-muted">{{ __('Aucun candidat ne correspond à votre recherche.') }}</p>
        </div>

        {{-- Étape 2 : le compteur du candidat choisi --}}
        <div data-step="count" hidden class="scroll-mt-20">
            <div class="card overflow-hidden shadow-soft">
                <div class="flex items-center gap-4 border-b border-line px-4 py-3 sm:p-5" data-card style="border-top: 6px solid var(--c, var(--color-signal))">
                    <img data-photo alt="" class="h-14 w-14 shrink-0 rounded-full object-cover sm:h-16 sm:w-16" hidden>
                    <span data-initials class="flex h-14 w-14 shrink-0 sm:h-16 sm:w-16 items-center justify-center rounded-full bg-paper-2 text-lg font-bold text-muted" dir="ltr"></span>
                    <div class="min-w-0">
                        <p class="mono text-xs uppercase tracking-[.08em] text-muted"><span>{{ __('N°') }}</span> <span data-number dir="ltr"></span> · <span data-label></span></p>
                        <p data-name class="mt-1 font-display text-xl font-bold sm:text-2xl leading-tight text-text"></p>
                        <p data-other class="text-muted"></p>
                    </div>
                </div>

                <div class="px-4 pb-4 pt-4 text-center sm:px-5 sm:pb-6 sm:pt-8">
                    <p id="counter-total-label" class="mono text-xs uppercase tracking-[.08em] text-muted">{{ __('Voix comptées') }}</p>
                    <p data-total aria-live="polite" aria-labelledby="counter-total-label" dir="ltr"
                       class="mt-1 font-display text-[clamp(3.5rem,min(24vw,13vh),9rem)] font-extrabold leading-none tabular-nums text-text transition-transform duration-150">0</p>
                    <p data-last class="mt-2 min-h-5 text-sm text-muted"></p>

                    {{-- dir="ltr" : « + 1 » reste à droite, sous le pouce, en arabe comme en français. --}}
                    <div class="mt-4 grid grid-cols-[1fr_2fr] gap-3 sm:mt-8" dir="ltr">
                        <button type="button" data-dec aria-label="{{ __('Retirer une voix') }}"
                                class="flex h-[clamp(4.5rem,13vh,6rem)] items-center justify-center rounded-[14px] border-2 border-line bg-white font-display text-4xl font-bold text-text transition active:scale-95 disabled:opacity-40 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-signal">
                            <span dir="ltr">−&#8239;1</span>
                        </button>
                        <button type="button" data-inc aria-label="{{ __('Ajouter une voix') }}"
                                class="flex h-[clamp(4.5rem,13vh,6rem)] items-center justify-center rounded-[14px] bg-action font-display text-5xl font-bold text-white shadow-soft transition hover:bg-action-hover active:scale-95 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-signal">
                            <span dir="ltr">+&#8239;1</span>
                        </button>
                    </div>
                    <p class="mt-4 hidden text-xs text-muted sm:block">{{ __('Au clavier : « + » ou flèche haut pour ajouter, « − » ou flèche bas pour retirer.') }}</p>
                </div>
            </div>

            {{-- Total de départ : pour qui arrive en cours de dépouillement ou reprend un décompte tenu ailleurs. --}}
            <details class="card group mt-4 px-5 sm:mt-6" data-set-box>
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 py-2 font-semibold text-text [&::-webkit-details-marker]:hidden">
                    {{ __('Fixer le total') }}
                    @include('partials.icon', ['name' => 'chevron', 'class' => 'w-5 h-5 shrink-0 text-muted transition-transform group-open:rotate-180', 'stroke' => 2])
                </summary>
                <form data-set class="pb-4" novalidate>
                    <label for="counter-set" class="block text-sm text-muted">{{ __('Vous arrivez en cours de dépouillement ? Saisissez le nombre de voix déjà comptées : le compteur reprendra à partir de ce total.') }}</label>
                    <div class="mt-3 flex gap-3">
                        <input id="counter-set" type="text" inputmode="numeric" autocomplete="off" maxlength="6" required dir="ltr"
                               placeholder="10"
                               class="h-12 w-32 rounded-md border border-line bg-paper-2 px-4 text-lg font-semibold text-text tabular-nums outline-none focus:border-action focus:ring-2 focus:ring-action/30">
                        <button type="submit" class="btn btn-primary">{{ __('Appliquer') }}</button>
                    </div>
                    <p data-set-error hidden class="mt-2 text-sm text-error" role="alert">{{ __('Saisissez un nombre entier entre 0 et 99 999.') }}</p>
                </form>
            </details>

            <div class="mt-4 flex flex-wrap justify-between gap-3 sm:mt-6">
                <button type="button" data-change class="btn btn-ghost">{{ __('Changer de candidat') }}</button>
                <button type="button" data-reset class="btn btn-ghost text-error">{{ __('Remettre à zéro') }}</button>
            </div>
            <p class="mt-4 flex items-start gap-2 text-xs text-muted">
                <span class="mt-px shrink-0 text-action">@include('partials.icon', ['name' => 'lock', 'class' => 'w-3.5 h-3.5'])</span>
                {{ __('Décompte personnel et non officiel, gardé sur cet appareil.') }}
            </p>
        </div>
    </section>

    @php
        $texts = [
            'last'    => __('Dernière action : :action à :time'),
            'reset'   => __('Remettre à zéro le décompte de :name ? Cette action est définitive.'),
            'resetOk' => __('Décompte remis à zéro.'),
            'set'     => __('Total fixé à :n à :time'),
            'replace' => __('Remplacer le total actuel (:current) par :n ?'),
        ];
    @endphp
    <script @nonce>
    (function () {
        var root = document.querySelector('[data-counter]');
        if (!root) return;
        var KEY = 'digiverse.vote-counter';
        var t = {{ Js::from($texts) }};
        var $ = function (sel, el) { return (el || root).querySelector(sel); };
        var pick = $('[data-step="pick"]'), count = $('[data-step="count"]');
        var total = $('[data-total]'), last = $('[data-last]'), dec = $('[data-dec]');
        var state = load(), current = null, wakeLock = null;

        function load() {
            try { var s = JSON.parse(localStorage.getItem(KEY)); if (s && s.counts) return s; } catch (e) {}
            return { current: null, counts: {}, last: {} };
        }
        function save() { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {} }
        function button(id) { return id ? root.querySelector('[data-candidate="' + CSS.escape(String(id)) + '"]') : null; }

        function render(action) {
            var n = state.counts[current.id] || 0;
            total.textContent = n.toLocaleString('fr-FR');
            dec.disabled = n === 0;
            var l = state.last[current.id];
            var time = l ? new Date(l.at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }) : '';
            last.textContent = !l ? '' : l.a === '='
                ? t.set.replace(':n', l.n.toLocaleString('fr-FR')).replace(':time', time)
                : t.last.replace(':action', l.a).replace(':time', time);
            if (action) {
                total.style.transform = 'scale(' + (action === '+1' ? 1.08 : 0.94) + ')';
                setTimeout(function () { total.style.transform = ''; }, 140);
                if (navigator.vibrate) navigator.vibrate(action === '+1' ? 15 : [30, 40, 30]);
            }
        }

        function show(btn) {
            var d = btn.dataset;
            current = { id: d.candidate, name: d.name };
            state.current = d.candidate; save();
            $('[data-name]', count).textContent = d.name;
            $('[data-other]', count).textContent = d.other || '';
            $('[data-number]', count).textContent = d.number;
            $('[data-label]', count).textContent = d.label;
            $('[data-card]', count).style.setProperty('--c', d.color);
            var img = $('[data-photo]', count), ini = $('[data-initials]', count);
            img.hidden = !d.photo; ini.hidden = !!d.photo;
            if (d.photo) img.src = d.photo; else ini.textContent = d.initials;
            pick.hidden = true; count.hidden = false;
            $('[data-set-box]').open = false; setInput.value = ''; setError.hidden = true;
            render();
            keepAwake();
            count.scrollIntoView({ block: 'start' });
        }

        function change(delta) {
            if (!current) return;
            var n = Math.max(0, (state.counts[current.id] || 0) + delta);
            if (n === (state.counts[current.id] || 0)) return;
            state.counts[current.id] = n;
            state.last[current.id] = { a: delta > 0 ? '+1' : '−1', at: Date.now() };
            save(); render(delta > 0 ? '+1' : '-1');
        }

        // Écran allumé pendant le comptage (si le navigateur le permet).
        function keepAwake() {
            if (!('wakeLock' in navigator) || count.hidden || document.visibilityState !== 'visible') return;
            navigator.wakeLock.request('screen').then(function (l) { wakeLock = l; }).catch(function () {});
        }
        document.addEventListener('visibilitychange', keepAwake);

        root.querySelectorAll('[data-candidate]').forEach(function (btn) {
            btn.addEventListener('click', function () { show(btn); });
        });
        $('[data-inc]').addEventListener('click', function () { change(1); });
        dec.addEventListener('click', function () { change(-1); });
        $('[data-change]').addEventListener('click', function () {
            current = null; state.current = null; save();
            count.hidden = true; pick.hidden = false;
            if (wakeLock) { wakeLock.release().catch(function () {}); wakeLock = null; }
            root.scrollIntoView({ block: 'start' });
        });
        $('[data-reset]').addEventListener('click', function () {
            if (!current || !confirm(t.reset.replace(':name', current.name))) return;
            delete state.counts[current.id]; delete state.last[current.id];
            save(); render(); last.textContent = t.resetOk;
        });

        // Fixer le total : valeur entière de 0 à 99 999, confirmée si elle remplace un décompte en cours.
        var setForm = $('[data-set]'), setInput = $('#counter-set'), setError = $('[data-set-error]');
        setForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!current) return;
            // Chiffres arabes (٠-٩) et persans (۰-۹) ramenés à 0-9 ; espaces ignorés.
            var raw = setInput.value.replace(/[\u0660-\u0669]/g, function (c) { return c.charCodeAt(0) - 0x0660; })
                .replace(/[\u06F0-\u06F9]/g, function (c) { return c.charCodeAt(0) - 0x06F0; }).replace(/\s+/g, ''), n = Number(raw);
            var ok = /^\d{1,5}$/.test(raw) && n <= 99999;
            setError.hidden = ok;
            if (!ok) { setInput.focus(); return; }
            var before = state.counts[current.id] || 0;
            if (before > 0 && before !== n && !confirm(t.replace.replace(':current', before.toLocaleString('fr-FR')).replace(':n', n.toLocaleString('fr-FR')))) return;
            state.counts[current.id] = n;
            state.last[current.id] = { a: '=', n: n, at: Date.now() };
            save(); render(n >= before ? '+1' : '-1');
            setInput.value = ''; $('[data-set-box]').open = false;
        });

        document.addEventListener('keydown', function (e) {
            if (count.hidden || e.ctrlKey || e.metaKey || e.altKey || /INPUT|TEXTAREA|SELECT/.test(e.target.tagName)) return;
            if (e.key === '+' || e.key === '=' || e.key === 'ArrowUp') { e.preventDefault(); change(1); }
            else if (e.key === '-' || e.key === 'ArrowDown') { e.preventDefault(); change(-1); }
        });

        // Recherche : nom (français ou arabe) ou numéro sur le bulletin.
        var search = $('[data-search]'), noMatch = $('[data-no-match]');
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase(), any = false;
            root.querySelectorAll('[data-deck]').forEach(function (deck) {
                var deckAny = false;
                deck.querySelectorAll('[data-candidate]').forEach(function (btn) {
                    var ok = !q || btn.dataset.searchText.indexOf(q) !== -1 || btn.dataset.number === q;
                    btn.parentNode.hidden = !ok; deckAny = deckAny || ok;
                });
                deck.hidden = !deckAny; any = any || deckAny;
            });
            noMatch.hidden = any;
        });

        // Retour sur la page : on reprend le candidat suivi.
        var resume = button(state.current);
        if (resume) show(resume);
    })();
    </script>
@endsection
