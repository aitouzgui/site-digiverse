@extends('layouts.site')

@section('title', $post->title)
@section('description', $post->seoDescription())
@section('og_type', 'article')

@push('head')
    @if ($preview)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'         => 'BlogPosting',
                    'headline'      => $post->title,
                    'description'   => $post->seoDescription(),
                    'inLanguage'    => $post->locale,
                    'datePublished' => $post->published_at?->toIso8601String(),
                    'dateModified'  => $post->updated_at?->toIso8601String(),
                    'mainEntityOfPage' => $post->url(),
                    'image'         => asset('assets/images/digiverse-og.png'),
                    'author'        => ['@type' => 'Organization', 'name' => config('site.name'), 'url' => Locales::route('home')],
                    'publisher'     => [
                        '@type' => 'Organization', 'name' => config('site.name'),
                        'logo'  => ['@type' => 'ImageObject', 'url' => asset('assets/images/digiverse-icon-512.png')],
                    ],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => __('Accueil'), 'item' => Locales::route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => __('Actualités'), 'item' => Locales::route('blog.index')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => $post->url()],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
@endpush

@section('content')
    @if ($preview)
        <div class="fixed inset-x-0 bottom-0 z-40 bg-amber-100 px-4 py-2 text-center text-sm font-medium text-amber-900" lang="fr" dir="ltr">
            Aperçu — {{ $post->isPublished() ? 'article publié' : ($post->isScheduled() ? 'publication programmée le '.$post->published_at->format('d/m/Y H:i') : 'brouillon non publié') }}
        </div>
    @endif

    @php
        $meta = ($post->published_at ? '<time datetime="'.e($post->published_at->toDateString()).'">'.e($post->published_at->translatedFormat('d F Y')).'</time> · ' : '')
              . e(trans_choice(':count min de lecture', $post->readingMinutes()));
    @endphp
    @include('partials.page-hero', [
        'crumbs' => [[__('Accueil'), Locales::route('home')], [__('Actualités'), Locales::route('blog.index')]],
        'title'  => $post->title,
        'lead'   => $post->excerpt,
        'meta'   => $meta,
        'narrow' => true,
    ])

    <article class="mx-auto max-w-3xl px-4 py-16 sm:px-8 lg:py-20">
        <div class="post-body">{!! $post->html() !!}</div>

        <aside class="on-ink relative mt-16 overflow-hidden rounded-[28px] bg-ink-950 p-8 text-white sm:p-10">
            <div class="relative">
                <p class="eyebrow">{{ __('Démo · Sans engagement') }}</p>
                <p class="mt-4 font-display text-3xl font-bold">{{ __('Un projet qui mérite d’être bien fait.') }}</p>
                <a href="{{ Locales::route('home') }}#demo" class="btn btn-signal mt-7">
                    {{ __('Parler à un expert') }}
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])
                </a>
            </div>
        </aside>
    </article>

    @if ($more->isNotEmpty())
        <section class="border-t border-line bg-paper-2">
            <div class="mx-auto max-w-7xl px-4 py-20 sm:px-8">
                <p class="eyebrow">{{ __('À lire aussi') }}</p>
                <div class="mt-8 grid gap-4 sm:grid-cols-3">
                    @foreach ($more as $other)
                        <a href="{{ $other->url() }}" class="card group p-6 transition duration-300 hover:-translate-y-1 hover:shadow-soft">
                            <p class="font-display text-lg font-semibold text-text group-hover:text-action">{{ $other->title }}</p>
                            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-muted">{{ $other->excerpt ?: $other->seoDescription() }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
