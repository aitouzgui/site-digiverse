{{--
    Gabarit des pages publiques secondaires (pages solution, blog).
    Sections : title, description ; @stack('head') pour les données structurées.
    $alternates (facultatif) : [locale => URL] des versions traduites ; sinon calculées
    depuis la route courante. $ogImage (facultatif).
--}}
@php
    $alternates ??= collect(Locales::SUPPORTED)->mapWithKeys(fn ($l, $code) => [$code => Locales::switchUrl($code)])->all();
    $canonical = $alternates[app()->getLocale()] ?? url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ Locales::dir() }}" class="no-js scroll-smooth" style="scroll-padding-top: 88px;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B0A12">
    {{-- Filet de sécurité : si app.js ne s'exécute pas (erreur, bloqueur), le contenu .reveal réapparaît. --}}
    <script @nonce>document.documentElement.classList.remove('no-js');setTimeout(function(){if(!window.digiverseReady)document.documentElement.classList.add('no-js')},3000)</script>
    <title>@yield('title') — {{ config('site.name') }}</title>
    <meta name="description" content="@yield('description')">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach ($alternates as $code => $href)
    <link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}">
    @endforeach
    @if (isset($alternates[Locales::DEFAULT]))
    <link rel="alternate" hreflang="x-default" href="{{ $alternates[Locales::DEFAULT] }}">
    @endif
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/digiverse-icon-180.png') }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title')">
    <meta property="og:description" content="@yield('description')">
    <meta property="og:image" content="{{ $ogImage ?? asset('assets/images/digiverse-og.png') }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ Locales::SUPPORTED[app()->getLocale()]['og'] }}">
    <meta property="og:site_name" content="{{ config('site.name') }}">
    <meta name="twitter:card" content="summary_large_image">
    @stack('head')
    <script @nonce>
        // Libellés utilisés par resources/js/app.js (menu mobile)
        window.digiverseI18n = {{ Js::from(['openMenu' => __('Ouvrir le menu'), 'closeMenu' => __('Fermer le menu')]) }};
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-text antialiased">

    @include('partials.landing.navbar')

    <main id="contenu" tabindex="-1">
        @yield('content')
    </main>

    @include('partials.landing.footer')
    {{-- Masquée sur les pages qui en ont besoin (ex. compteur de voix : boutons en bas d'écran). --}}
    @unless (View::hasSection('no_floating'))
        @include('partials.landing.floating')
    @endunless
    @include('partials.analytics')
</body>
</html>
