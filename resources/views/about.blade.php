@extends('layouts.site')

@php
    use App\Support\SeoPages;
    $years = now()->year - config('site.since');
    $activities = [
        ['scale',  __('Produits juridiques'),        __('La famille Avocatique : gestion de cabinet, sites web, veille judiciaire, audiences et délais.'), 'avocatique-x'],
        ['hotel',  __('Hôtellerie digitale'),        __('Hotel OS, le système d’exploitation numérique de l’hôtel.'), 'hotel-os'],
        ['vote',   __('Vote électronique'),          __('Des scrutins vérifiables pour les ordres, associations, entreprises et institutions.'), 'vote'],
        ['cpu',    __('Intelligence artificielle'),  __('Agents, automatisations et modèles intégrés à vos outils.'), 'ia'],
        ['layers', __('Applications sur-mesure'),    __('Une application par organisme, de l’étude à la maintenance.'), 'sur-mesure'],
    ];
@endphp

@section('title', __('À propos'))
@section('description', __(':name, entreprise marocaine spécialisée en informatique et en technologies juridiques, active depuis :year à Casablanca.', ['name' => config('site.name'), 'year' => config('site.since')]))

@section('content')
    @include('partials.page-hero', [
        'crumbs'  => [[__('Accueil'), Locales::route('home')], [__('À propos'), null]],
        'eyebrow' => __('À propos'),
        'title'   => __(':n ans d’expertise informatique au Maroc.', ['n' => $years]),
        'lead'    => __('Digiverse est une entreprise marocaine spécialisée en informatique et en technologies juridiques, active depuis :year à Casablanca. Elle accompagne entreprises, institutions, ordres professionnels, cabinets d’avocats et hôteliers.', ['year' => config('site.since')]),
        'actions' => true,
    ])

    {{-- Chiffres clés --}}
    <section class="bg-paper py-16 sm:py-24">
        <div class="mx-auto grid max-w-7xl gap-5 px-4 sm:px-8 md:grid-cols-3">
            @foreach ([
                [__(':n ans', ['n' => $years]), __('d’expérience informatique continue, depuis :year.', ['year' => config('site.since')])],
                [__('Sur-mesure'), __('des solutions adaptées à vos procédures, vos utilisateurs et vos objectifs.')],
                [__('De bout en bout'), __('étude, conception, développement, intégration, formation et support.')],
            ] as $i => [$value, $text])
            <div class="reveal card shadow-soft relative overflow-hidden p-7" style="--d:{{ $i }}">
                <span class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-signal to-rose" aria-hidden="true"></span>
                <p class="font-display text-4xl font-bold text-text">{{ $value }}</p>
                <p class="mt-3 leading-relaxed text-muted">{{ $text }}</p>
            </div>
            @endforeach
        </div>
    </section>

    {{-- Ce que nous faisons --}}
    <section class="border-t border-line bg-paper-2 py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-8">
            <p class="eyebrow reveal">01 · {{ __('Ce que nous faisons') }}</p>
            <h2 class="h-section reveal mt-5 max-w-3xl text-text" style="--d:1">{{ __('Cinq activités, une même exigence.') }}</h2>
            <p class="lead reveal mt-6 max-w-2xl text-muted" style="--d:2">{{ __('Digiverse est la société mère d’Avocatique X et d’Avocatique Web, et l’éditeur de Digiverse Hotel OS.') }}</p>
            <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($activities as $i => [$icon, $title, $text, $key])
                <a href="{{ SeoPages::url($key) }}" class="reveal card group flex flex-col p-6 transition duration-300 hover:-translate-y-1 hover:shadow-soft" style="--d:{{ $i }}">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-text text-white transition-colors group-hover:bg-action">@include('partials.icon', ['name' => $icon, 'class' => 'w-5 h-5'])</span>
                    <h3 class="mt-5 font-display text-lg font-semibold text-text">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Mission et principes --}}
    <section class="hero-ink on-ink py-16 text-white sm:py-24">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-8 lg:grid-cols-[1fr_1.2fr] lg:gap-20">
            <div>
                <p class="eyebrow reveal">02 · {{ __('Notre mission') }}</p>
                <h2 class="h-section reveal mt-5" style="--d:1">{{ __('Moderniser les méthodes de travail, sans les brusquer.') }}</h2>
                <p class="lead reveal mt-6 text-ink-300" style="--d:2">{{ __('Nous aidons les organisations à moderniser leurs méthodes de travail avec des solutions sécurisées, innovantes et adaptées à leurs besoins, de l’analyse au déploiement, à la formation et à la maintenance.') }}</p>
            </div>
            <ul class="space-y-4">
                @foreach ([
                    ['target', __('Rigueur'), __('Un logiciel doit pouvoir durer dix ans.')],
                    ['sparkle', __('Sobriété'), __('Rien qui ne serve pas.')],
                    ['users', __('Proximité'), __('Petites équipes, décisions rapides, dialogue direct.')],
                ] as $i => [$icon, $title, $text])
                <li class="reveal card-ink flex items-start gap-5 p-6" style="--d:{{ $i + 1 }}">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/5 text-signal">@include('partials.icon', ['name' => $icon, 'class' => 'w-5 h-5'])</span>
                    <span><span class="block font-display text-xl font-semibold">{{ $title }}</span><span class="mt-1 block text-ink-300">{{ $text }}</span></span>
                </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Ancrage marocain --}}
    <section class="bg-paper py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-8">
            <p class="eyebrow reveal">03 · {{ __('Ancrage marocain') }}</p>
            <h2 class="h-section reveal mt-5 max-w-3xl text-text" style="--d:1">{{ __('Conçu ici, utilisé ici.') }}</h2>
            <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['pin', __('Barreaux'), __('Avocatique X est utilisé par des cabinets des barreaux de Casablanca, Marrakech, Agadir et El Jadida.')],
                    ['receipt', __('Fiscalité marocaine'), __('Factures conformes : TVA 20 % et retenue à la source IR 10 %.')],
                    ['languages', __('Arabe / français'), __('Des interfaces bilingues pour les produits juridiques.')],
                    ['headset', __('Assistance'), __('Par téléphone, à distance ou sur site.')],
                ] as $i => [$icon, $title, $text])
                <div class="reveal card p-6" style="--d:{{ $i }}">
                    <span class="text-action">@include('partials.icon', ['name' => $icon, 'class' => 'w-6 h-6'])</span>
                    <h3 class="mt-4 font-display text-lg font-semibold text-text">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Carrières --}}
    <section id="carrieres" class="border-t border-line bg-paper-2 py-16 sm:py-24">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-8 lg:grid-cols-[1fr_1fr] lg:items-center lg:gap-20">
            <div>
                <p class="eyebrow reveal">04 · {{ __('Carrières') }}</p>
                <h2 class="h-section reveal mt-5 text-text" style="--d:1">{{ __('Construire des logiciels qui durent.') }}</h2>
                <p class="lead reveal mt-6 text-muted" style="--d:2">{{ __('Développeurs, chefs de projet, consultants, support : si la rigueur, la sobriété et la proximité vous parlent, envoyez-nous une candidature spontanée.') }}</p>
            </div>
            <div class="reveal card shadow-soft p-7 sm:p-9" style="--d:2">
                <ul class="space-y-3 text-text">
                    @foreach ([__('Développement web et mobile'), __('Intelligence artificielle et données'), __('Gestion de projet et conseil'), __('Support et formation des clients')] as $domain)
                    <li class="flex items-center gap-3"><span class="text-ok">@include('partials.icon', ['name' => 'check', 'class' => 'w-5 h-5', 'stroke' => 2.5])</span>{{ $domain }}</li>
                    @endforeach
                </ul>
                <div class="perforation mt-7 flex flex-col gap-3 pt-7 sm:flex-row">
                    <a href="{{ Locales::route('home') }}#contact" class="btn btn-primary">{{ __('Candidature spontanée') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])</a>
                    <a href="mailto:{{ config('site.email') }}?subject={{ rawurlencode(__('Candidature spontanée')) }}" class="btn btn-ghost">{{ config('site.email') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
