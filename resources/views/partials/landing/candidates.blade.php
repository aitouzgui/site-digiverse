@php
    /** @var \Illuminate\Support\Collection $candidateGroups decks (Candidate::grouped) : bâtonnier, ou une catégorie du Conseil par deck */
    $categories = \App\Models\Candidate::CATEGORIES;
    $stage = \App\Models\Candidate::activeCategory();
    $total = $candidateGroups->sum(fn ($deck) => $deck['lists']->flatten()->count());
    $electionDate = \App\Models\Setting::get('candidates_election_date');
    $electionDate = $electionDate ? \Illuminate\Support\Carbon::parse($electionDate)->locale(app()->getLocale()) : null;
    $first = $stage;
    $cardIndex = 0;
    $asPageHeading ??= false;
    $headingTag = $asPageHeading ? 'h1' : 'h2';
    $defaultView = \App\Models\Candidate::defaultView();
@endphp
    <!-- ============================================ -->
    <!-- CANDIDATS — élections du Barreau de Casablanca -->
    <!-- ============================================ -->
    <section id="candidats" class="cand-section {{ $defaultView === '3d' ? 'is-3d' : '' }} hero-ink on-ink relative overflow-hidden {{ $asPageHeading ? 'pt-24 pb-14 sm:pb-20 lg:pt-28 lg:pb-24' : 'py-16 sm:py-24 lg:py-28' }} text-white" aria-labelledby="candidats-title"
             data-candidates data-default-view="{{ $defaultView }}" style="--cat-active: {{ $candidateGroups->first()['color'] ?? $categories[$first]['color'] }}">
        {{-- Choix mémorisé du visiteur appliqué avant le premier affichage (pas de bascule visible). --}}
        <script @nonce>try { var v = localStorage.getItem('digiverse.candidates.view'); if (v === '3d' || v === 'slider') document.currentScript.parentNode.classList.toggle('is-3d', v === '3d'); } catch (e) {}</script>
        <div class="cand-glow pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-8">
            {{-- Deux colonnes sur grand écran : le texte à gauche, le carrousel à droite, visible dès l'arrivée.
                 Sur mobile : titre, puis carrousel, puis le détail. --}}
            <div class="cand-split">
                <div class="cand-split-intro">
                    <p class="eyebrow reveal">{{ __('Élections · Barreau des avocats de Casablanca') }}</p>
                    <{{ $headingTag }} id="candidats-title" class="h-section cand-split-title reveal mt-5" style="--d:1">{{ __($categories[$first]['title']) }}</{{ $headingTag }}>
                    {{-- Mobile : l'annonce du scrutin, en bref, juste sous le titre (l'encadré complet
                         est en colonne sur grand écran). --}}
                    <ul class="cand-notice-short reveal mt-5 space-y-2 text-sm text-ink-300" role="note" style="--d:2">
                        <li class="flex items-start gap-2">@include('partials.icon', ['name' => 'vote', 'class' => 'mt-0.5 w-4 h-4 shrink-0 text-signal']) {{ __('Les élections du Barreau des avocats de Casablanca sont organisées par Digiverse.') }}</li>
                        <li class="flex items-start gap-2">@include('partials.icon', ['name' => 'chart', 'class' => 'mt-0.5 w-4 h-4 shrink-0 text-signal'])
                            @if ($electionDate)
                                {{ __('Les résultats seront publiés sur ce site à la clôture du vote, le :date.', ['date' => $electionDate->translatedFormat('j F Y')]) }}
                            @else
                                {{ __('Les résultats seront publiés sur ce site à la clôture du vote.') }}
                            @endif
                        </li>
                    </ul>
                </div>

                <div class="cand-split-details">
                    <p class="lead reveal mt-0 max-w-xl text-ink-300" style="--d:2">{{ __('Découvrez les candidates et candidats, présentés dans l’ordre du bulletin.') }}</p>
                <ul class="reveal mt-6 flex flex-wrap gap-2.5 text-sm" style="--d:3">
                    @if ($electionDate)
                        <li class="cand-chip">@include('partials.icon', ['name' => 'calendar', 'class' => 'w-4 h-4 text-signal']) {{ $electionDate->translatedFormat('j F Y') }}</li>
                    @endif
                    <li class="cand-chip">@include('partials.icon', ['name' => 'users', 'class' => 'w-4 h-4 text-signal']) {{ trans_choice(':count candidat|:count candidats', $total, ['count' => $total]) }}</li>
                    <li class="cand-chip">@include('partials.icon', ['name' => 'lock', 'class' => 'w-4 h-4 text-signal']) {{ __('Bulletins chiffrés') }}</li>
                </ul>
            {{-- Annonce : organisation du scrutin par Digiverse, publication des résultats. --}}
            <div class="cand-notice cand-notice-full reveal mt-8" role="note" style="--d:3">
                <div class="flex items-start gap-4">
                    <span class="cand-notice-icon" aria-hidden="true">@include('partials.icon', ['name' => 'vote', 'class' => 'w-5 h-5'])</span>
                    <div>
                        <p class="font-semibold text-white">{{ __('Les élections du Barreau des avocats de Casablanca sont organisées par Digiverse.') }}</p>
                        <p class="mt-1 text-sm text-ink-300">{{ __('Vote électronique chiffré, vérifiable et auditable.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <span class="cand-notice-icon" aria-hidden="true">@include('partials.icon', ['name' => 'chart', 'class' => 'w-5 h-5'])</span>
                    <div>
                        <p class="font-semibold text-white">
                            @if ($electionDate)
                                {{ __('Les résultats seront publiés sur ce site à la clôture du vote, le :date.', ['date' => $electionDate->translatedFormat('j F Y')]) }}
                            @else
                                {{ __('Les résultats seront publiés sur ce site à la clôture du vote.') }}
                            @endif
                        </p>
                        <p class="mt-1 text-sm text-ink-300">{{ __('Revenez consulter les résultats officiels dès la fin du scrutin.') }}</p>
                    </div>
                </div>
            </div>
            @includeWhen(\App\Models\Candidate::voteCounterAvailable(), 'partials.vote-counter-link')
                </div>

                <div class="cand-split-stage">
                {{-- Deux présentations des mêmes cartes : défilement à plat, ou carrousel 3D. --}}
                <div class="reveal flex flex-wrap items-center justify-end gap-3" style="--d:2">
                {{-- Guide de l'électeur (page « Comment voter »), mis en avant à côté du choix de présentation. --}}
                <a href="{{ \App\Support\Locales::route('pages.vote.guide') }}" class="btn btn-signal me-auto text-white">
                    @include('partials.icon', ['name' => 'vote', 'class' => 'w-4 h-4', 'stroke' => 2])
                    {{ __('vote_guide.menu') }}
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])
                </a>
                <div class="cand-views" role="group" aria-label="{{ __('Présentation des candidats') }}">
                    <button type="button" data-cand-view="slider" aria-pressed="{{ $defaultView === 'slider' ? 'true' : 'false' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="5" height="12" rx="1.5"/><rect x="10" y="6" width="5" height="12" rx="1.5"/><rect x="17" y="6" width="4" height="12" rx="1.5"/></svg>
                        {{ __('Défilement') }}
                    </button>
                    <button type="button" data-cand-view="3d" aria-pressed="{{ $defaultView === '3d' ? 'true' : 'false' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><ellipse cx="12" cy="12" rx="10" ry="4"/><rect x="9" y="5" width="6" height="10" rx="1.5"/></svg>
                        {{ __('Carrousel 3D') }}
                    </button>
                </div>
                </div>

            {{-- Catégories --}}
            @if ($candidateGroups->count() > 1)
                <div class="reveal mt-6 flex flex-wrap gap-2" role="tablist" aria-label="{{ __('Catégories') }}" style="--d:3">
                    @foreach ($candidateGroups as $deck)
                        <button type="button" role="tab" id="cand-tab-{{ $deck['key'] }}" aria-controls="cand-deck-{{ $deck['key'] }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                                class="cand-tab" data-cand-tab="{{ $deck['key'] }}" style="--cat: {{ $deck['color'] }}">
                            <span class="cand-tab-dot" aria-hidden="true"></span>
                            <span>{{ $deck['label'] }}</span>
                            <span class="cand-tab-count">{{ $deck['lists']->flatten()->count() }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            {{-- Une catégorie (« deck ») à la fois ; chaque liste est un carrousel. --}}
            <div class="mt-6">
                @foreach ($candidateGroups as $deck)
                    @php
                        $lists = $deck['lists'];
                        // Repère de la carte : « Conseil de l'Ordre · Catégorie 1 », ou « Bâtonnier ».
                        $deckLabel = $deck['key'] === $stage ? $deck['label'] : __($categories[$stage]['label']).' · '.$deck['label'];
                    @endphp
                    <div id="cand-deck-{{ $deck['key'] }}" class="cand-deck" data-cand-deck="{{ $deck['key'] }}" style="--cat: {{ $deck['color'] }}"
                         @if ($candidateGroups->count() > 1) role="tabpanel" aria-labelledby="cand-tab-{{ $deck['key'] }}" @endif
                         @unless ($loop->first) hidden @endunless>
                        @if ($deck['seats'])
                            <p class="mb-6 flex items-center gap-2 font-mono text-xs uppercase tracking-[.14em] text-ink-300">
                                <span class="h-2 w-2 rounded-full" style="background: {{ $deck['color'] }}" aria-hidden="true"></span>{{ $deck['seats'] }}
                            </p>
                        @endif
                        @foreach ($lists as $list => $candidates)
                            @php
                                $women = $list === 'women';
                                $long = $candidates->count() > 15;
                            @endphp
                            <div class="cand-list {{ $loop->first ? '' : 'mt-14' }}" data-cand-list style="{{ $women ? '--cat: #F472B6' : '' }}">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                                    <h3 class="cand-list-title">
                                        @include('partials.icon', ['name' => $women ? 'sparkle' : 'users', 'class' => 'w-4 h-4'])
                                        {{ match (true) {
                                            $women => __('Liste des femmes'),
                                            $lists->count() > 1 => __('Liste générale'),
                                            $deck['key'] === 'batonnier' => __('Les candidats au poste de bâtonnier'),
                                            default => $deck['label'],
                                        } }}
                                    </h3>
                                    <span class="font-mono text-xs uppercase tracking-[.18em] text-ink-400">{{ trans_choice(':count candidat|:count candidats', $candidates->count(), ['count' => $candidates->count()]) }}</span>

                                    <div class="ms-auto flex items-center gap-2" data-cand-controls>
                                        {{-- Longue liste (Conseil) : un point par candidat déborderait ; un compteur le remplace. --}}
                                        @if ($long)
                                            <span class="me-2 font-mono text-sm tabular-nums text-ink-300" dir="ltr" data-cand-count></span>
                                        @else
                                            <div class="me-2 hidden items-center gap-1.5 sm:flex" data-cand-dots role="group" aria-label="{{ __('Aller au candidat') }}" data-dot-label="{{ __('Candidat n° :n') }}"></div>
                                        @endif
                                        <button type="button" class="cand-nav" data-cand-prev aria-label="{{ __('Candidats précédents') }}">
                                            @include('partials.icon', ['name' => 'arrow', 'class' => 'w-5 h-5 rotate-180 rtl:rotate-0'])
                                        </button>
                                        <button type="button" class="cand-nav" data-cand-play aria-pressed="true" aria-label="{{ __('Défilement automatique') }}">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" data-icon-pause><path d="M7 5h3v14H7zM14 5h3v14h-3z"/></svg>
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" data-icon-play hidden><path d="M8 5v14l11-7z"/></svg>
                                        </button>
                                        <button type="button" class="cand-nav" data-cand-next aria-label="{{ __('Candidats suivants') }}">
                                            @include('partials.icon', ['name' => 'arrow', 'class' => 'w-5 h-5 rtl:rotate-180'])
                                        </button>
                                    </div>
                                </div>
                                <div class="cand-progress mt-4" aria-hidden="true"></div>
                                @if ($long)
                                    <div class="mt-4">
                                        <input type="search" data-cand-search autocomplete="off" aria-label="{{ __('Rechercher un candidat') }}"
                                               placeholder="{{ __('Nom, matricule ou numéro') }}" class="cand-search">
                                        <p class="mt-2 text-sm text-ink-300" role="status" data-cand-search-empty hidden>{{ __('Aucun candidat ne correspond à votre recherche.') }}</p>
                                    </div>
                                @endif

                                <div class="cand-stage">
                                <ul class="cand-track mt-6" data-cand-track tabindex="0" aria-label="{{ $deck['label'].($women ? ' · '.__('Liste des femmes') : '') }}">
                                    @foreach ($candidates as $candidate)
                                        @php $other = $candidate->otherName(); @endphp
                                        <li class="cand-slide" style="--i: {{ $loop->index }}" @if ($long) data-search-text="{{ $candidate->name_fr.' '.$candidate->name_ar }}" data-search-ids="{{ $candidate->ballot_order.' '.$candidate->matricule }}" @endif>
                                            <button type="button" class="cand-card" data-cand-open="{{ $cardIndex++ }}" data-tilt
                                                    aria-label="{{ __('Voir la fiche de :name', ['name' => $candidate->displayName()]) }}">
                                                <span class="cand-photo">
                                                    @if ($candidate->photoUrl())
                                                        <img src="{{ $candidate->photoUrl() }}" alt="" loading="lazy" decoding="async">
                                                    @else
                                                        <span class="cand-initials" dir="ltr">{{ $candidate->initials() }}</span>
                                                    @endif
                                                </span>
                                                <span class="cand-shine" aria-hidden="true"></span>
                                                <span class="cand-timer" aria-hidden="true"><span data-cand-timer></span></span>
                                                <span class="cand-number" title="{{ __('Numéro d’ordre') }}">{{ $candidate->ballot_order }}</span>
                                                @if ($women)<span class="cand-ribbon">{{ __('Liste des femmes') }}</span>@endif
                                                <span class="cand-info">
                                                    @if ($candidate->matricule)
                                                        <span class="cand-matricule">{{ __('Matricule') }} <bdi dir="ltr">{{ $candidate->matricule }}</bdi></span>
                                                    @endif
                                                    <span class="cand-name">{{ $candidate->displayName() }}</span>
                                                    @if ($other)<span class="cand-other" dir="{{ app()->getLocale() === 'ar' ? 'ltr' : 'rtl' }}">{{ $other }}</span>@endif
                                                    <span class="cand-meta">
                                                        @if ($candidate->sinceYear()){{ __('Inscrit au barreau depuis :year', ['year' => $candidate->sinceYear()]) }}@else{{ $deck['label'] }}@endif
                                                        <span class="cand-more" aria-hidden="true">@include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 rtl:rotate-180'])</span>
                                                    </span>
                                                </span>
                                            </button>

                                            {{-- Données de la fiche détaillée (lues par app.js). --}}
                                            <template data-cand-profile>
                                                <div data-name>{{ $candidate->displayName() }}</div>
                                                <div data-other>{{ $other }}</div>
                                                <div data-slogan>{{ $candidate->slogan() }}</div>
                                                <div data-photo>{{ $candidate->photoUrl() }}</div>
                                                <div data-initials>{{ $candidate->initials() }}</div>
                                                <div data-number>{{ $candidate->ballot_order }}</div>
                                                <div data-category>{{ $deckLabel }}{{ $women ? ' · '.__('Liste des femmes') : '' }}</div>
                                                <div data-matricule>{{ $candidate->matricule ? __('Matricule').' '.$candidate->matricule : '' }}</div>
                                                <div data-since>{{ $candidate->sinceLabel() }}</div>
                                                <div data-color>{{ $candidate->color() }}</div>
                                            </template>
                                        </li>
                                    @endforeach
                                </ul>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
                </div>{{-- /cand-split-stage --}}
            </div>{{-- /cand-split --}}

            <p class="mt-12 flex items-center gap-2 text-xs text-ink-400">
                @include('partials.icon', ['name' => 'shield', 'class' => 'w-4 h-4 shrink-0'])
                {{ __('Présentation dans l’ordre du bulletin, à titre d’information : Digiverse, organisateur technique du scrutin, ne donne aucune consigne de vote.') }}
            </p>
        </div>

        {{-- Fiche détaillée d'un candidat (présentation « un par un »). --}}
        <dialog class="cand-dialog" data-cand-dialog aria-labelledby="cand-dialog-name">
            <div class="cand-dialog-inner">
                <div class="cand-dialog-photo" data-d-photo></div>
                <div class="cand-dialog-body">
                    <p class="font-mono text-xs uppercase tracking-[.2em] text-signal" data-d-category></p>
                    <p class="cand-dialog-number" aria-hidden="true" data-d-number></p>
                    <h3 id="cand-dialog-name" class="cand-dialog-name" data-d-name></h3>
                    <p class="mt-2 text-lg font-semibold text-ink-300" data-d-other></p>
                    <p class="cand-matricule mt-3" data-d-matricule></p>
                    <blockquote class="cand-dialog-slogan" data-d-slogan></blockquote>
                    <p class="mt-6 font-mono text-xs uppercase tracking-[.16em] text-ink-400" data-d-since></p>

                    <div class="mt-auto flex items-center gap-3 pt-8">
                        <button type="button" class="cand-nav" data-d-prev aria-label="{{ __('Candidat précédent') }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'w-5 h-5 rotate-180 rtl:rotate-0'])</button>
                        <span class="font-mono text-sm tabular-nums text-ink-300" data-d-count></span>
                        <button type="button" class="cand-nav" data-d-next aria-label="{{ __('Candidat suivant') }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'w-5 h-5 rtl:rotate-180'])</button>
                    </div>
                </div>
                <button type="button" class="cand-close" data-d-close aria-label="{{ __('Fermer') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
        </dialog>
    </section>
