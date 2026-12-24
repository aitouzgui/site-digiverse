@php
    // Ancres de la page d'accueil : relatives sur l'accueil, absolues ailleurs (pages produit, blog, à propos).
    $anchorBase ??= Locales::isHome() ? '' : Locales::route('home');
    $electionMode = $electionMode ?? \App\Models\Candidate::homepageMode();
    // Premier élément : « Élections professionnelles », avec ses sous-éléments.
    $electionLinks = [
        ...match ($electionMode) {
            'candidates'         => [[$anchorBase.'#candidats', __('Candidats'), '#candidats']],
            'results', 'pending' => [[$anchorBase.'#resultats', __('Résultats'), '#resultats']],
            default              => [],
        },
        [$anchorBase.'#vote', __('Vote électronique'), '#vote'],
        [Locales::route('pages.vote.guide'), __('Comment voter'), null],
        // Suivi du dépouillement : ouvert tant que la rubrique Candidats a des candidats publiés (bâtonnier seulement).
        ...(in_array($electionMode, ['candidates', 'results', 'pending'], true) && \App\Models\Candidate::voteCounterAvailable()
            ? [[Locales::route('vote.counter'), __('Suivre le dépouillement'), null]]
            : []),
        // Galerie des anciens Bâtonniers, dès qu'une fiche est publiée.
        ...(\App\Support\HeritageShow::isPublic() ? [[Locales::route('heritage'), __('Mémoire du Barreau'), null]] : []),
    ];
    $navLinks = [
        [$anchorBase.'#produits', __('Produits'), '#produits'],
        [$anchorBase.'#secteurs', __('Secteurs'), '#secteurs'],
        [$anchorBase.'#methode', __('Méthode'), '#methode'],
        [Locales::route('about'), __('À propos'), null],
        [$anchorBase.'#contact', __('Contact'), '#contact'],
    ];
    // Lien « Blog » masqué tant qu'aucun article n'est publié dans cette langue.
    if (\App\Models\Post::hasPublished()) {
        $navLinks[] = [Locales::route('blog.index'), __('Actualités'), null];
    }
    // Boutique en ligne (site externe, ouvert dans un nouvel onglet) ; masquée si l'adresse est vidée dans le back office.
    if (config('site.boutique_url')) {
        $navLinks[] = [config('site.boutique_url'), __('Visiter la boutique'), null, true];
    }
@endphp
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-[60] focus:rounded-full focus:bg-signal focus:px-4 focus:py-2 focus:font-semibold focus:text-ink-950">{{ __('Aller au contenu') }}</a>

    <nav id="navbar" class="site-navbar fixed inset-x-0 top-0 z-50 px-3 pt-3 sm:px-5" aria-label="{{ __('Navigation principale') }}">
        <div class="nav-shell mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 rounded-full ps-4 pe-2 lg:h-16 lg:ps-6">
            <a href="{{ Locales::route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="{{ __('Digiverse — accueil') }}">
                <img src="{{ asset('assets/images/digiverse-icon-128.png') }}" alt="" width="36" height="36" class="h-8 w-8 lg:h-9 lg:w-9" fetchpriority="high">
                <span dir="ltr" class="font-display text-[1.55rem] font-extrabold leading-none text-white">Digi<span class="text-signal">Verse</span></span>
            </a>

            <div class="hidden items-center gap-3.5 whitespace-nowrap xl:flex 2xl:gap-6">
                <div class="nav-group" data-nav-group>
                    <button type="button" class="nav-link inline-flex items-center gap-1" aria-expanded="false" aria-controls="nav-elections">
                        {{ __('Élections professionnelles') }}
                        <svg class="nav-caret h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <div id="nav-elections" class="nav-dropdown">
                        <ul class="rounded-2xl border border-white/10 bg-ink-950/95 p-2 shadow-2xl backdrop-blur-xl">
                            @foreach ($electionLinks as [$href, $label, $spy])
                            <li><a href="{{ $href }}" class="nav-sublink" @if ($spy) data-spy="{{ $spy }}" @elseif (url()->current() === $href) aria-current="true" @endif>{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @foreach ($navLinks as $link)
                    @php [$href, $label, $spy] = $link; $external = $link[3] ?? false; @endphp
                    <a href="{{ $href }}" class="nav-link" @if ($external) target="_blank" rel="noopener" @elseif ($spy) data-spy="{{ $spy }}" @elseif (url()->current() === $href) aria-current="true" @endif>{{ $label }}@if ($external) <span aria-hidden="true">↗</span>@endif</a>
                @endforeach
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                @include('partials.lang-switcher', ['class' => 'inline-flex items-center gap-1.5 min-h-11 min-w-11 justify-center rounded-full px-2.5 py-2 text-sm font-medium text-ink-300 transition hover:bg-white/5 hover:text-white max-[379px]:[&>span]:sr-only'])
                <a href="{{ $anchorBase }}#demo" class="btn btn-signal hidden !min-h-10 !px-5 text-sm sm:inline-flex">
                    {{ __('Demander une démo') }}
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])
                </a>
                <button id="mobile-menu-btn" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-white transition hover:bg-white/10 xl:hidden" aria-label="{{ __('Ouvrir le menu') }}" aria-expanded="false" aria-controls="mobile-menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path class="menu-open" d="M4 7h16M4 12h16M4 17h10"/>
                        <path class="menu-close hidden" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Menu mobile -->
        <div id="mobile-menu" class="hidden xl:hidden">
            <div class="mx-auto mt-2 max-w-7xl overflow-hidden rounded-3xl border border-white/10 bg-ink-950/95 p-3 backdrop-blur-xl">
                <p class="px-4 pt-2 pb-1 text-xs font-semibold uppercase tracking-wider text-signal">{{ __('Élections professionnelles') }}</p>
                <ul class="grid gap-1 sm:grid-cols-2">
                    @foreach ($electionLinks as [$href, $label])
                    <li>
                        <a href="{{ $href }}" class="flex items-center justify-between rounded-2xl px-4 py-3.5 text-base font-medium text-white transition hover:bg-white/5">
                            <span>{{ $label }}</span>
                            <span class="mono text-xs text-ink-400">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        </a>
                    </li>
                    @endforeach
                </ul>
                <div class="my-2 border-t border-white/10"></div>
                <ul class="grid gap-1 sm:grid-cols-2">
                    @foreach ($navLinks as $i => $link)
                    @php [$href, $label] = $link; $external = $link[3] ?? false; @endphp
                    <li>
                        <a href="{{ $href }}" @if ($external) target="_blank" rel="noopener" @endif class="flex items-center justify-between rounded-2xl px-4 py-3.5 text-base font-medium text-white transition hover:bg-white/5">
                            <span>{{ $label }}@if ($external) <span aria-hidden="true">↗</span>@endif</span>
                            <span class="mono text-xs text-ink-400">{{ str_pad($i + 1 + count($electionLinks), 2, '0', STR_PAD_LEFT) }}</span>
                        </a>
                    </li>
                    @endforeach
                </ul>
                <a href="{{ $anchorBase }}#demo" class="btn btn-signal mt-3 w-full">
                    {{ __('Demander une démo') }}
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])
                </a>
            </div>
        </div>
    </nav>
