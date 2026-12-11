@php
    $title = __(':name — Logiciels, vote électronique et IA au Maroc depuis :year', ['name' => config('site.name'), 'year' => config('site.since')]);
    $description = __(':name, entreprise marocaine depuis :year : Avocatique X pour les cabinets d’avocats, vote électronique vérifiable, Hotel OS pour l’hôtellerie, intelligence artificielle et applications sur-mesure.', ['name' => config('site.name'), 'year' => config('site.since')]);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ Locales::dir() }}" class="no-js scroll-smooth" style="scroll-padding-top: 88px;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B0A12">
    {{-- Filet de sécurité : si app.js ne s'exécute pas (erreur, bloqueur), le contenu .reveal réapparaît. --}}
    <script @nonce>document.documentElement.classList.remove('no-js');setTimeout(function(){if(!window.digiverseReady)document.documentElement.classList.add('no-js')},3000)</script>
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ Locales::route('home') }}">
    @foreach (Locales::SUPPORTED as $code => $lang)
    <link rel="alternate" hreflang="{{ $code }}" href="{{ Locales::route('home', [], $code) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ Locales::route('home', [], Locales::DEFAULT) }}">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/digiverse-icon-180.png') }}">
    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ asset('assets/images/digiverse-og.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ Locales::route('home') }}">
    <meta property="og:locale" content="{{ Locales::SUPPORTED[app()->getLocale()]['og'] }}">
    <meta property="og:site_name" content="{{ config('site.name') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ asset('assets/images/digiverse-og.png') }}">
    <!-- Données structurées -->
    <script type="application/ld+json">
        {!! json_encode([
            '@context'      => 'https://schema.org',
            '@type'         => 'Organization',
            'name'          => config('site.name'),
            'url'           => Locales::route('home'),
            'logo'          => asset('assets/images/digiverse-icon-512.png'),
            'image'         => asset('assets/images/digiverse-og.png'),
            'description'   => $description,
            'foundingDate'  => (string) config('site.since'),
            'email'         => config('site.email'),
            'telephone'     => config('site.phone'),
            'address'       => ['@type' => 'PostalAddress', 'addressLocality' => config('site.city'), 'addressCountry' => 'MA'],
            'sameAs'        => array_values(config('site.social')),
            'makesOffer'    => array_map(fn ($key) => [
                '@type' => 'Offer',
                'itemOffered' => ['@type' => 'Service', 'name' => \App\Support\SeoPages::content($key)['menu'], 'url' => \App\Support\SeoPages::url($key)],
            ], array_keys(\App\Support\SeoPages::PAGES)),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
    <script @nonce>
        // Libellés utilisés par resources/js/app.js (menu, validation des formulaires)
        window.digiverseI18n = {{ Js::from([
            'openMenu'      => __('Ouvrir le menu'),
            'closeMenu'     => __('Fermer le menu'),
            'nameRequired'  => __('Le nom est requis.'),
            'emailRequired' => __("L'email est requis."),
            'emailInvalid'  => __('Adresse email invalide.'),
            'subjectRequired' => __('Veuillez choisir un sujet.'),
            'messageRequired' => __('Le message est requis.'),
            'messageTooShort' => __('Message trop court (min. 10 caractères).'),
            'companyRequired' => __("Le nom de l'organisation est requis."),
        ]) }};
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-text antialiased">

    @php
        // Pendant l'élection, l'accueil s'ouvre (avant le hero, avec le titre principal) sur :
        // les candidats pendant la campagne, l'annonce du dépouillement après le vote,
        // puis les résultats une fois publiés dans le back-office.
        $electionMode = \App\Models\Candidate::homepageMode();
    @endphp
    @include('partials.landing.navbar', ['electionMode' => $electionMode])
    @if ($electionMode === 'candidates')
        @include('partials.landing.candidates', ['candidateGroups' => \App\Models\Candidate::grouped(), 'asPageHeading' => true])
    @elseif ($electionMode)
        @include('partials.landing.results', ['pending' => $electionMode === 'pending'])
    @endif
    @include('partials.landing.hero', ['heroTag' => $electionMode ? 'h2' : 'h1'])

    <main id="contenu" tabindex="-1">
        @include('partials.landing.mission')
        @include('partials.landing.products')
        @include('partials.landing.sectors')
        @include('partials.landing.vote')
        @include('partials.landing.method')
        @include('partials.landing.values')
        @include('partials.landing.offers')
        @include('partials.landing.demo')
        @include('partials.landing.contact')
        @include('partials.landing.faq')
    </main>

    @include('partials.landing.footer')

    @include('partials.landing.floating')
    @include('partials.analytics')

</body>
</html>
