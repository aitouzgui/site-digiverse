@extends('layouts.site')

@section('title', __('Actualités : LegalTech, vote électronique, hôtellerie et IA'))
@section('description', __('Actualités et conseils de Digiverse : digitalisation des cabinets d’avocats, vote électronique, hôtellerie digitale et intelligence artificielle.'))

{{-- Blog encore vide : la page reste accessible mais n'est pas indexée. --}}
@if ($posts->isEmpty())
    @push('head')
    <meta name="robots" content="noindex, follow">
    @endpush
@endif

@section('content')
    @include('partials.page-hero', [
        'crumbs'  => [[__('Accueil'), Locales::route('home')], [__('Actualités'), null]],
        'eyebrow' => e(__('Actualités')),
        'title'   => __('Actualités Digiverse'),
        'lead'    => __('Actualités et conseils de Digiverse : digitalisation des cabinets d’avocats, vote électronique, hôtellerie digitale et intelligence artificielle.'),
    ])

    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-8 lg:py-24">
        @if ($posts->isEmpty())
            <div class="card mx-auto max-w-xl p-10 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-paper-2 text-action">@include('partials.icon', ['name' => 'invoice', 'class' => 'w-7 h-7'])</span>
                <p class="mt-5 text-muted">{{ __('Les premiers articles arrivent bientôt.') }}</p>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $i => $post)
                    <article class="reveal card group relative flex flex-col p-7 transition duration-300 hover:-translate-y-1 hover:shadow-soft" style="--d:{{ $i % 3 }}">
                        <p class="mono text-xs uppercase tracking-[.06em] text-muted">
                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d F Y') }}</time>
                            · {{ trans_choice(':count min de lecture', $post->readingMinutes()) }}
                        </p>
                        <h2 class="mt-4 font-display text-xl font-semibold leading-snug text-text group-hover:text-action">
                            <a href="{{ $post->url() }}" class="after:absolute after:inset-0">{{ $post->title }}</a>
                        </h2>
                        <p class="mt-3 flex-1 leading-relaxed text-muted">{{ $post->excerpt ?: $post->seoDescription() }}</p>
                        <div class="perforation mt-6 pt-4">
                            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-action">{{ __('Lire l’article') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 rtl:-scale-x-100', 'stroke' => 2])</span>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-12">{{ $posts->links() }}</div>
        @endif
    </section>
@endsection
