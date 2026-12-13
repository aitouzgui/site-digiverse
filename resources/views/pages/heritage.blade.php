{{--
    Mémoire du Barreau : galerie publique des anciens Bâtonniers, par décennie.
    $presidents : fiches publiées (HeritageShow::presidents()), dans l'ordre de la galerie.
    Textes d'ouverture et de clôture : réglages de la présentation (back office).
--}}
@extends('layouts.site')

@use('App\Support\HeritageShow')

@php
    $locale = Locales::current();
    $showNumber = HeritageShow::showNumber();
    $first = $presidents->min('term_start');
    $last = $presidents->max(fn ($p) => $p->term_end ?? $p->term_start);
    // Chapitres par décennie de début de mandat, dans l'ordre de la galerie.
    $decades = $presidents->values()->map(fn ($p, $i) => [$p, $i + 1])->groupBy(fn ($row) => intdiv($row[0]->term_start, 10) * 10);
    $ogImage = $presidents->first(fn ($p) => $p->photoUrl())?->photoUrl();
@endphp

@section('title', __('Mémoire du Barreau : les anciens Bâtonniers'))
@section('description', __('Galerie des anciens Bâtonniers du Barreau des avocats de Casablanca, de :from à :to.', ['from' => $first, 'to' => $last]))

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type'    => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('Accueil'), 'item' => Locales::route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => __('Mémoire du Barreau'), 'item' => Locales::route('heritage')],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('no_floating', '1')

@section('content')
    {{-- Cérémonie : carrousel plein écran (titre H1 sur son carton d'ouverture). --}}
    @include('partials.heritage-ceremony', ['presidents' => $presidents])

    <section id="galerie" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-12 sm:px-8 lg:py-20">
        <p class="eyebrow">{{ __('Toute la galerie') }}</p>
        <p class="mt-3 max-w-2xl text-muted">{{ __(':count mandats', ['count' => $presidents->count()]) }} · <bdi dir="ltr">{{ $first }} – {{ $last }}</bdi></p>
        <div class="mt-10"></div>
        @foreach ($decades as $decade => $rows)
            <div @class(['mt-10 sm:mt-14 lg:mt-20' => ! $loop->first])>
                <h2 class="flex items-center gap-4 font-display text-xl font-bold text-text sm:text-3xl">
                    <span>{{ __('Années :decade', ['decade' => $decade]) }}</span>
                    <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
                </h2>

                <ul class="mt-6 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($rows as [$president, $number])
                        @php $other = $locale === 'ar' ? $president->name_fr : $president->name_ar; @endphp
                        <li class="card reveal flex flex-col overflow-hidden">
                            <div class="relative aspect-[4/5] overflow-hidden bg-ink-950">
                                @if ($photo = $president->photoUrl())
                                    <img src="{{ $photo }}" alt="{{ $president->nameFor($locale) }}" loading="lazy" decoding="async"
                                         class="h-full w-full object-cover object-top">
                                @else
                                    <span class="flex h-full w-full items-center justify-center font-display text-3xl sm:text-5xl font-bold text-ink-400" aria-hidden="true">{{ $president->initials() }}</span>
                                @endif
                                @if ($showNumber)
                                    <span class="mono absolute top-2 start-2 rounded-full bg-ink-950/80 px-2 py-0.5 text-[11px] text-white sm:top-3 sm:start-3 sm:px-2.5 sm:py-1 sm:text-xs">{{ __('N° :number', ['number' => $number]) }}</span>
                                @endif
                                <span class="mono absolute bottom-2 end-2 rounded-full bg-[#D9BC7A] px-2 py-0.5 text-[11px] font-semibold text-ink-950 sm:bottom-3 sm:end-3 sm:px-3 sm:py-1 sm:text-sm" dir="ltr">{{ $president->termLabel() }}</span>
                            </div>
                            <div class="flex flex-1 flex-col p-3 sm:p-5">
                                <h3 class="font-display text-sm font-semibold leading-snug text-text sm:text-lg">{{ $president->nameFor($locale) }}</h3>
                                @if ($other && trim($other) !== $president->nameFor($locale))
                                    <p class="mt-1 text-xs text-muted sm:text-sm" dir="{{ $locale === 'ar' ? 'ltr' : 'rtl' }}">{{ $other }}</p>
                                @endif
                                @if ($bio = $president->biographyFor($locale))
                                    <p class="mt-2 text-xs leading-relaxed text-muted sm:mt-3 sm:text-sm">{{ $bio }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <blockquote class="mx-auto mt-16 max-w-3xl border-s-4 border-[#D9BC7A] ps-6 font-display text-xl leading-relaxed text-text sm:text-2xl lg:mt-24">
            {{ HeritageShow::outroText($locale) }}
        </blockquote>
    </section>
@endsection
