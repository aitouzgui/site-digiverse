@php
    $guarantees = [
        ['lock',   __('Chiffrement de bout en bout'), __('Chaque bulletin est chiffré au moment où il est déposé.')],
        ['eye',    __('Vérifiabilité individuelle'),  __('L’électeur vérifie que son vote a été compté, sans révéler son choix.')],
        ['shield', __('Audit indépendant'),           __('Des systèmes conçus pour être audités par un tiers.')],
        ['zap',    __('Une expérience sans accroc'),  __('Simple pour l’électeur, maîtrisée pour l’organisateur, résultats en temps réel.')],
    ];
    $uses = [__('Ordres professionnels'), __('Associations & fédérations'), __('Comités & conseils d’administration'), __('Élections syndicales'), __('Assemblées générales à distance'), __('Institutions')];
@endphp
    <!-- ============================================ -->
    <!-- VOTE ÉLECTRONIQUE -->
    <!-- ============================================ -->
    <section id="vote" class="bg-paper py-16 sm:py-24 lg:py-32" aria-labelledby="vote-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-8">
            <div class="grid gap-12 lg:grid-cols-[1fr_1fr] lg:items-end lg:gap-20">
                <div>
                    <p class="eyebrow reveal">04 · {{ __('Vote électronique') }}</p>
                    <h2 id="vote-title" class="h-section reveal mt-5 text-text" style="--d:1">{{ __('Des élections vérifiables, à la seconde près.') }}</h2>
                </div>
                <div>
                    <p class="lead reveal text-muted" style="--d:2">{{ __('Associations, ordres professionnels, entreprises et institutions au Maroc et en Afrique organisent avec nous des scrutins en ligne rigoureux, vérifiables et simples.') }}</p>
                    <div class="reveal mt-6 flex flex-col gap-3 sm:flex-row" style="--d:3">
                        <a href="{{ \App\Support\SeoPages::url('vote') }}" class="btn btn-primary">{{ __('Découvrir la plateforme') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])</a>
                        <a href="#demo" data-product="vote-electronique" class="btn btn-ghost">{{ __('Organiser un scrutin') }}</a>
                    </div>
                </div>
            </div>

            <ol class="mt-14 grid gap-px overflow-hidden rounded-[20px] border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($guarantees as $i => [$icon, $title, $text])
                <li class="reveal bg-white p-7" style="--d:{{ $i }}">
                    <div class="flex items-center justify-between">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-paper-2 text-action">@include('partials.icon', ['name' => $icon, 'class' => 'w-5 h-5'])</span>
                        <span class="mono text-xs text-muted" dir="ltr">0{{ $i + 1 }}</span>
                    </div>
                    <h3 class="mt-6 font-display text-xl font-semibold text-text">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </li>
                @endforeach
            </ol>

            <div class="reveal mt-8 flex flex-wrap items-center gap-3">
                <span class="mono me-2 text-xs uppercase tracking-[.08em] text-muted">{{ __('Cas d’usage') }}</span>
                @foreach ($uses as $use)
                <span class="rounded-full border border-line bg-white px-3.5 py-1.5 text-sm text-text">{{ $use }}</span>
                @endforeach
            </div>

            {{-- Guide de l'électeur en vidéo (page « Comment voter ») ; interrupteur : config site.vote_guide_video --}}
            @if (config('site.vote_guide_video'))
            @php $guide = trans('vote_guide'); @endphp
            <a href="{{ Locales::route('pages.vote.guide') }}" class="card group reveal mt-10 flex flex-col overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-soft sm:flex-row sm:items-center">
                <span class="relative block aspect-video shrink-0 overflow-hidden bg-ink-950 sm:w-80">
                    <img src="{{ asset('assets/videos/'.$guide['video']['file'].'.jpg') }}" alt="" loading="lazy" width="1280" height="720"
                         class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    <span class="absolute inset-0 flex items-center justify-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white/95 text-action shadow-soft transition group-hover:bg-action group-hover:text-white">
                            <svg viewBox="0 0 24 24" class="ms-1 h-6 w-6" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z"/></svg>
                        </span>
                    </span>
                    <span class="mono absolute bottom-2 end-2 rounded bg-ink-950/80 px-1.5 py-0.5 text-xs text-white" dir="ltr">{{ intdiv($guide['video']['seconds'], 60) }}:{{ str_pad($guide['video']['seconds'] % 60, 2, '0', STR_PAD_LEFT) }}</span>
                </span>
                <span class="block p-6 sm:px-8">
                    <span class="mono block text-xs uppercase tracking-[.08em] text-action">{{ $guide['badge'] }}</span>
                    <span class="mt-2 block font-display text-xl font-semibold text-text">{{ __('Comment voter : le parcours de l’électeur en vidéo') }}</span>
                    <span class="mt-1.5 block text-sm leading-relaxed text-muted">{{ __('De la carte de vote à l’urne : le choix des candidats sur la borne, la vérification et le bulletin imprimé. Vidéo en arabe.') }}</span>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-action">{{ __('Voir la vidéo') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 rtl:-scale-x-100', 'stroke' => 2])</span>
                </span>
            </a>
            @endif
        </div>
    </section>
