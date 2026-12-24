{{-- Page « solution » : contenu dans lang/{locale}/pages.php, clé $key. --}}
@extends('layouts.site')

@section('title', $page['title'])
@section('description', $page['description'])

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'    => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => __('Accueil'), 'item' => Locales::route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $page['menu'], 'item' => \App\Support\SeoPages::url($key)],
                    ],
                ],
                [
                    '@type'      => 'FAQPage',
                    'inLanguage' => app()->getLocale(),
                    'mainEntity' => array_map(fn ($f) => [
                        '@type' => 'Question', 'name' => $f['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                    ], $page['faq']),
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
@endpush

@section('content')
    @php
        $eyebrow = view('partials.icon', ['name' => $icon, 'class' => 'w-4 h-4'])->render().' '.e($page['badge']);
    @endphp
    @include('partials.page-hero', [
        'crumbs'  => [[__('Accueil'), Locales::route('home')], [$page['menu'], null]],
        'eyebrow' => $eyebrow,
        'title'   => $page['h1'],
        'lead'    => $page['intro'],
        'actions' => true,
        // « config:… » : adresse réglée dans le back office ; vide = bouton masqué.
        'external' => (function ($external) {
            if (! $external || ! str_starts_with($external[0], 'config:')) {
                return $external;
            }
            $url = config(substr($external[0], 7));

            return $url ? [$url, $external[1]] : null;
        })($page['external'] ?? null),
    ])

    {{-- Contenu : sommaire collant + sections numérotées --}}
    <div class="mx-auto grid max-w-6xl gap-12 px-4 py-20 sm:px-8 lg:grid-cols-[220px_1fr] lg:gap-16 lg:py-28">
        <aside class="hidden lg:block">
            <nav aria-label="{{ __('Sommaire') }}" class="sticky top-32">
                <p class="mono text-xs uppercase tracking-[.1em] text-muted">{{ __('Sommaire') }}</p>
                <ol class="mt-4 space-y-2.5 border-s border-line ps-4 text-sm">
                    @foreach ($page['sections'] as $i => $section)
                        <li><a href="#s{{ $i + 1 }}" class="text-muted transition hover:text-action">{{ $section['title'] }}</a></li>
                    @endforeach
                    <li><a href="#faq-page" class="text-muted transition hover:text-action">{{ __('Questions fréquentes') }}</a></li>
                </ol>
            </nav>
        </aside>

        <article class="max-w-3xl space-y-16">
            @foreach ($page['sections'] as $i => $section)
                <section id="s{{ $i + 1 }}" class="reveal">
                    <span class="mono text-xs text-action" dir="ltr">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h2 class="mt-2 font-display text-3xl font-bold text-text">{{ $section['title'] }}</h2>
                    @foreach ($section['text'] ?? [] as $paragraph)
                        <p class="mt-4 text-[1.0625rem] leading-relaxed text-muted">{{ $paragraph }}</p>
                    @endforeach
                    @if (! empty($section['list']))
                        <ul class="card mt-6 divide-y divide-line">
                            @foreach ($section['list'] as $item)
                                <li class="flex items-start gap-3 px-5 py-4 text-text">
                                    <span class="mt-0.5 text-ok">@include('partials.icon', ['name' => 'check', 'class' => 'w-5 h-5', 'stroke' => 2.5])</span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach

            {{-- Guide de l'électeur en vidéo, pour une page qui en a un (route « pages.{clé}.guide ») ; interrupteur : config site.vote_guide_video --}}
            @if (config('site.vote_guide_video') && Route::has(Locales::routeName("pages.{$key}.guide")))
                <a href="{{ Locales::route("pages.{$key}.guide") }}" class="card group reveal flex items-center gap-5 p-6 transition duration-300 hover:-translate-y-1 hover:shadow-soft">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-text text-white transition-colors group-hover:bg-action">
                        @include('partials.icon', ['name' => 'eye', 'class' => 'w-5 h-5'])
                    </span>
                    <span>
                        <span class="block font-display text-lg font-semibold text-text">{{ __('Comment voter : le parcours de l’électeur en vidéo') }}</span>
                        <span class="mt-1 block text-sm text-muted">{{ __('De la carte de vote à l’urne : le choix des candidats sur la borne, la vérification et le bulletin imprimé. Vidéo en arabe.') }}</span>
                    </span>
                </a>
            @endif

            {{-- FAQ --}}
            <section id="faq-page" class="reveal">
                <h2 class="font-display text-3xl font-bold text-text">{{ __('Questions fréquentes') }}</h2>
                <div class="mt-6 divide-y divide-line border-y border-line">
                    @foreach ($page['faq'] as $faq)
                        <details class="faq-item group">
                            <summary class="flex cursor-pointer items-start justify-between gap-6 py-5 text-start">
                                <span class="font-display text-lg font-semibold text-text group-hover:text-action">{{ $faq['q'] }}</span>
                                <span class="faq-icon mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-line bg-white text-text">@include('partials.icon', ['name' => 'plus', 'class' => 'w-4 h-4', 'stroke' => 2])</span>
                            </summary>
                            <p class="pb-6 pe-14 leading-relaxed text-muted">{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        </article>
    </div>

    {{-- Maillage interne --}}
    <section class="border-t border-line bg-paper-2">
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-8">
            <p class="eyebrow">{{ __('À découvrir aussi') }}</p>
            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                @foreach (\App\Support\SeoPages::related($key) as $relatedKey)
                    @php $related = \App\Support\SeoPages::content($relatedKey); @endphp
                    <a href="{{ \App\Support\SeoPages::url($relatedKey) }}" class="card group p-6 transition duration-300 hover:-translate-y-1 hover:shadow-soft">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-text text-white transition-colors group-hover:bg-action">
                            @include('partials.icon', ['name' => \App\Support\SeoPages::PAGES[$relatedKey]['icon'], 'class' => 'w-5 h-5'])
                        </span>
                        <p class="mt-5 font-display text-lg font-semibold text-text">{{ $related['menu'] }}</p>
                        <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-muted">{{ $related['description'] }}</p>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-action">{{ __('Découvrir en détail') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 rtl:-scale-x-100', 'stroke' => 2])</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endsection
