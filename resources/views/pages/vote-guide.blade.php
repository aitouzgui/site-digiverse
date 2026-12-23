{{-- Page « Comment voter » : contenu dans lang/{locale}/vote_guide.php, rattachée à la page Vote électronique. --}}
@extends('layouts.site')

@php
    $video = $guide['video'];
    $showVideo = config('site.vote_guide_video');
    $videoUrl = asset('assets/videos/'.$video['file'].'.mp4');
    $posterUrl = asset('assets/videos/'.$video['file'].'.jpg');
    $voteUrl = \App\Support\SeoPages::url('vote');
    $voteMenu = \App\Support\SeoPages::content('vote')['menu'];
    $ogImage = $posterUrl;
@endphp

@section('title', $guide['title'])
@section('description', $guide['description'])

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'    => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => __('Accueil'), 'item' => Locales::route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $voteMenu, 'item' => $voteUrl],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $guide['menu'], 'item' => Locales::route('pages.vote.guide')],
                    ],
                ],
                ...($showVideo ? [[
                    '@type'        => 'VideoObject',
                    'name'         => $guide['title'],
                    'description'  => $guide['description'],
                    'inLanguage'   => $video['lang'],
                    'thumbnailUrl' => $posterUrl,
                    'contentUrl'   => $videoUrl,
                    'uploadDate'   => '2026-12-23',
                    'duration'     => 'PT'.intdiv($video['seconds'], 60).'M'.($video['seconds'] % 60).'S',
                ]] : []),
                [
                    '@type'      => 'FAQPage',
                    'inLanguage' => app()->getLocale(),
                    'mainEntity' => array_map(fn ($f) => [
                        '@type' => 'Question', 'name' => $f['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                    ], $guide['faq']),
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
@endpush

@section('content')
    @include('partials.page-hero', [
        'crumbs'  => [[__('Accueil'), Locales::route('home')], [$voteMenu, $voteUrl], [$guide['menu'], null]],
        'eyebrow' => view('partials.icon', ['name' => 'vote', 'class' => 'w-4 h-4'])->render().' '.e($guide['badge']),
        'title'   => $guide['h1'],
        'lead'    => $guide['intro'],
    ])

    {{-- La vidéo, en arabe sur les deux versions de la page (interrupteur : config site.vote_guide_video) --}}
    @if ($showVideo)
    <section class="mx-auto max-w-5xl px-4 pt-16 sm:px-8 lg:pt-20" aria-labelledby="video-title">
        <h2 id="video-title" class="font-display text-3xl font-bold text-text">{{ $video['title'] }}</h2>
        <div class="card mt-6 overflow-hidden p-2 shadow-soft">
            <video class="block aspect-video w-full rounded-[10px] bg-ink-950" controls preload="metadata" playsinline lang="{{ $video['lang'] }}"
                   poster="{{ $posterUrl }}" aria-describedby="video-caption">
                <source src="{{ $videoUrl }}" type="video/mp4">
                <a href="{{ $videoUrl }}">{{ __('Télécharger la vidéo') }}</a>
            </video>
        </div>
        <p id="video-caption" class="mt-3 text-sm text-muted">{{ $video['caption'] }}</p>
    </section>
    @endif

    {{-- Les huit étapes --}}
    <section class="mx-auto max-w-5xl px-4 py-16 sm:px-8 lg:py-20" aria-labelledby="steps-title">
        <p class="eyebrow">{{ __('Le parcours') }}</p>
        <h2 id="steps-title" class="mt-3 font-display text-3xl font-bold text-text">{{ __('Huit étapes, de l’accueil à l’urne') }}</h2>
        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($guide['steps'] as $i => $step)
                <li class="card reveal p-6">
                    <span class="mono flex h-10 w-10 items-center justify-center rounded-full bg-text text-sm font-semibold text-white" dir="ltr">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-4 font-display text-xl font-semibold text-text">{{ $step['title'] }}</h3>
                    <p class="mt-2 leading-relaxed text-muted">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- À retenir + FAQ --}}
    <div class="border-t border-line bg-paper-2">
        <div class="mx-auto grid max-w-5xl gap-12 px-4 py-16 sm:px-8 lg:grid-cols-2 lg:py-20">
            <section aria-labelledby="tips-title">
                <h2 id="tips-title" class="font-display text-3xl font-bold text-text">{{ $guide['tips_title'] }}</h2>
                <ul class="card mt-6 divide-y divide-line">
                    @foreach ($guide['tips'] as $tip)
                        <li class="flex items-start gap-3 px-5 py-4 text-text">
                            <span class="mt-0.5 text-ok">@include('partials.icon', ['name' => 'check', 'class' => 'w-5 h-5', 'stroke' => 2.5])</span>
                            <span>{{ $tip }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section id="faq-page" aria-labelledby="faq-title">
                <h2 id="faq-title" class="font-display text-3xl font-bold text-text">{{ __('Questions fréquentes') }}</h2>
                <div class="mt-6 divide-y divide-line border-y border-line">
                    @foreach ($guide['faq'] as $faq)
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
        </div>
    </div>

    {{-- Retour vers l'offre --}}
    <section class="mx-auto flex max-w-5xl flex-col items-start gap-4 px-4 py-16 sm:flex-row sm:items-center sm:justify-between sm:px-8">
        <p class="max-w-xl text-lg text-text">{{ __('Vous organisez un scrutin ? Découvrez notre solution de vote électronique.') }}</p>
        <a href="{{ $voteUrl }}" class="btn btn-primary">
            {{ $voteMenu }}
            @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])
        </a>
    </section>
@endsection
