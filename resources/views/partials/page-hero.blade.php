{{--
    En-tête sombre des pages secondaires (solution, blog, légal) — voir DESIGN.md.
    $crumbs  : [[libellé, url|null], …] (fil d'Ariane, la page courante en dernier, sans url)
    $eyebrow : petite étiquette au-dessus du titre (facultatif)
    $title   : titre H1
    $lead    : chapeau (facultatif)
    $meta    : ligne d'informations sous le chapeau (facultatif, HTML échappé)
    $actions : true pour afficher les boutons démo / produits
    $external : [url, libellé] d'un site produit externe (facultatif)
    $narrow  : true pour une colonne de lecture (articles, légal)
    $compact : true pour un en-tête bas (outils où le contenu doit apparaître tout de suite)
--}}
<header class="hero-ink on-ink relative isolate overflow-hidden text-white">
    <div class="relative mx-auto px-4 sm:px-8 {{ ! empty($compact) ? 'pb-8 pt-24 lg:pb-12 lg:pt-32' : 'pb-16 pt-32 lg:pb-20 lg:pt-40' }} {{ ! empty($narrow) ? 'max-w-3xl' : 'max-w-5xl' }}">
        @if (! empty($crumbs))
        <nav aria-label="{{ __('Fil d’Ariane') }}" class="mono {{ ! empty($compact) ? 'mb-4' : 'mb-8' }} text-xs uppercase tracking-[.08em] text-ink-400">
            <ol class="flex flex-wrap items-center gap-2">
                @foreach ($crumbs as $i => [$label, $url])
                    @if ($i > 0)<li aria-hidden="true" class="text-ink-700">/</li>@endif
                    <li @if (! $url) aria-current="page" class="text-ink-300" @endif>
                        @if ($url)<a href="{{ $url }}" class="transition hover:text-white">{{ $label }}</a>@else{{ $label }}@endif
                    </li>
                @endforeach
            </ol>
        </nav>
        @endif

        @if (! empty($eyebrow))
            <p class="eyebrow">{!! $eyebrow !!}</p>
        @endif
        <h1 class="{{ ! empty($compact) ? 'font-display text-3xl font-bold leading-tight sm:text-4xl mt-3' : 'h-section mt-5' }} max-w-4xl">{{ $title }}</h1>
        @if (! empty($lead))
            <p class="{{ ! empty($compact) ? 'mt-3 text-base sm:text-lg' : 'lead mt-6' }} max-w-2xl text-ink-300">{{ $lead }}</p>
        @endif
        @if (! empty($meta))
            <p class="mono mt-6 text-xs uppercase tracking-[.08em] text-ink-400">{!! $meta !!}</p>
        @endif
        @if (! empty($actions))
        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
            <a href="{{ Locales::route('home') }}#demo" class="btn btn-signal">
                {{ __('Demander une démo') }}
                @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])
            </a>
            @if (! empty($external))
            <a href="{{ $external[0] }}" target="_blank" rel="noopener" class="btn btn-ghost-ink">{{ $external[1] }} ↗</a>
            @else
            <a href="{{ Locales::route('home') }}#produits" class="btn btn-ghost-ink">{{ __('Tous nos produits') }}</a>
            @endif
        </div>
        @endif
    </div>
</header>
