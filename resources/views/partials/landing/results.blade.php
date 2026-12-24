@php
    /**
     * Rubrique « Résultats » : remplace la présentation des candidats en tête de l'accueil.
     * $pending = scrutin terminé, résultats pas encore publiés (annonce du dépouillement).
     */
    $pending ??= false;
    $category = \App\Models\Candidate::activeCategory();
    $meta = \App\Models\Candidate::CATEGORIES[$category];
    $results = $pending ? collect() : \App\Models\Candidate::results();
    $electionDate = \App\Models\Setting::get('candidates_election_date');
    $electionDate = $electionDate ? \Illuminate\Support\Carbon::parse($electionDate)->locale(app()->getLocale()) : null;
    // Le bâtonnier est élu à choix unique : la part des suffrages a un sens. Pour le Conseil
    // (plusieurs choix par bulletin), additionner les voix ne donne pas un nombre de votants.
    $showShare = $category === 'batonnier';
@endphp
    <!-- ============================================ -->
    <!-- RÉSULTATS — élections du Barreau de Casablanca -->
    <!-- ============================================ -->
    <section id="resultats" class="cand-section hero-ink on-ink relative overflow-hidden pt-28 pb-16 text-white sm:pb-24 lg:pt-36 lg:pb-28"
             aria-labelledby="resultats-title" style="--cat-active: {{ $meta['color'] }}">
        <div class="cand-glow pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-5xl px-4 sm:px-8">
            <p class="eyebrow reveal">{{ __('Élections · Barreau des avocats de Casablanca') }}</p>

            @if ($pending)
                <h1 id="resultats-title" class="h-section reveal mt-5" style="--d:1">{{ __('Dépouillement en cours') }}</h1>
                <p class="lead reveal mt-6 max-w-2xl text-ink-300" style="--d:2">
                    {{ $electionDate
                        ? __('Le vote du :date est clos. Les résultats officiels seront publiés sur cette page dès leur proclamation.', ['date' => $electionDate->translatedFormat('j F Y')])
                        : __('Le vote est clos. Les résultats officiels seront publiés sur cette page dès leur proclamation.') }}
                </p>
                <div class="cand-notice reveal mt-10" role="note" style="--d:3">
                    <div class="flex items-start gap-4">
                        <span class="cand-notice-icon" aria-hidden="true">@include('partials.icon', ['name' => 'vote', 'class' => 'w-5 h-5'])</span>
                        <p class="font-semibold text-white">{{ __('Les élections du Barreau des avocats de Casablanca sont organisées par Digiverse.') }}</p>
                    </div>
                    <div class="flex items-start gap-4">
                        <span class="cand-notice-icon" aria-hidden="true">@include('partials.icon', ['name' => 'chart', 'class' => 'w-5 h-5'])</span>
                        <p class="font-semibold text-white">{{ __('Revenez consulter les résultats officiels dès la fin du scrutin.') }}</p>
                    </div>
                </div>
                @includeWhen(\App\Models\Candidate::voteCounterAvailable(), 'partials.vote-counter-link')
            @else
                <h1 id="resultats-title" class="h-section reveal mt-5" style="--d:1">{{ __('Résultats : :category', ['category' => __($meta['label'])]) }}</h1>
                <p class="lead reveal mt-6 max-w-2xl text-ink-300" style="--d:2">
                    {{ $electionDate
                        ? __('Résultats officiels du scrutin du :date, organisé par Digiverse.', ['date' => $electionDate->translatedFormat('j F Y')])
                        : __('Résultats officiels du scrutin, organisé par Digiverse.') }}
                </p>

                {{-- Un classement par catégorie du Conseil (le bâtonnier : un seul). --}}
                @foreach ($results as $deck)
                    @if ($results->count() > 1 || $deck['seats'])
                        <div class="mt-14 border-t border-white/10 pt-8">
                            <h2 class="flex items-center gap-2 font-display text-2xl font-semibold text-white">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $deck['color'] }}" aria-hidden="true"></span>{{ $deck['label'] }}
                            </h2>
                            @if ($deck['seats'])<p class="mt-1 font-mono text-xs uppercase tracking-[.14em] text-ink-300">{{ $deck['seats'] }}</p>@endif
                        </div>
                    @endif
                @foreach ($deck['lists'] as $list => $candidates)
                    @php
                        $max = max(1, (int) $candidates->max('votes'));
                        $sum = (int) $candidates->sum('votes');
                        $listsCount = $deck['lists']->count();
                    @endphp
                    <div class="{{ $results->count() > 1 || $deck['seats'] ? 'mt-6' : 'mt-12' }}">
                        @if ($listsCount > 1 || $list === 'women')
                            <h3 class="text-sm font-semibold uppercase tracking-[0.18em] {{ $list === 'women' ? 'text-pink-300' : 'text-ink-300' }}">{{ __(\App\Models\Candidate::LISTS[$list]) }}</h3>
                        @else
                            <h3 class="sr-only">{{ __(\App\Models\Candidate::LISTS[$list]) }}</h3>
                        @endif
                        <ol class="res-list mt-4">
                            @foreach ($candidates as $rank => $candidate)
                                @php $share = $sum > 0 ? $candidate->votes / $sum * 100 : 0; @endphp
                                <li @class(['res-row reveal', 'is-elected' => $candidate->is_elected]) style="--d: {{ min($rank, 8) }}; --c: {{ $candidate->color() }}; --w: {{ round(($candidate->votes ?? 0) / $max * 100, 2) }}%">
                                    <span class="res-rank" aria-label="{{ __('Rang :n', ['n' => $rank + 1]) }}">{{ $rank + 1 }}</span>
                                    <span class="res-avatar" aria-hidden="true">
                                        @if ($candidate->photoUrl())
                                            <img src="{{ $candidate->photoUrl() }}" alt="" loading="lazy">
                                        @else
                                            {{ $candidate->initials() }}
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                                            <p class="font-semibold text-white">
                                                {{ $candidate->displayName() }}
                                                @if ($candidate->is_elected)
                                                    <span class="res-badge">{{ __('Élu(e)') }}</span>
                                                @endif
                                            </p>
                                            <p class="tabular-nums text-white">
                                                <span class="font-semibold">{{ trans_choice(':count voix|:count voix', $candidate->votes ?? 0, ['count' => number_format($candidate->votes ?? 0, 0, ',', ' ')]) }}</span>
                                                @if ($showShare)<span class="ms-2 text-ink-300">{{ __(':pct % des suffrages exprimés', ['pct' => number_format($share, 1, ',', ' ')]) }}</span>@endif
                                            </p>
                                        </div>
                                        <p class="text-xs text-ink-400">{{ __('N° :n sur le bulletin', ['n' => $candidate->ballot_order]) }}@if ($candidate->otherName()) · {{ $candidate->otherName() }}@endif</p>
                                        <div class="res-bar mt-2" aria-hidden="true"><span></span></div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endforeach
                @endforeach
            @endif
        </div>
    </section>
