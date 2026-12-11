{{--
    Gabarit des pages légales (FR et AR). Sections : title, badge, meta_description, updated_at, content.
    Même en-tête, pied de page et boutons flottants que le reste du site.
--}}
@php
    // Les sections courtes sont déjà échappées par Blade : on les décode avant de les repasser à un {{ }}.
    $legalTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $legalBadge = trim($__env->yieldContent('badge'));
    $legalUpdated = trim($__env->yieldContent('updated_at'));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ Locales::dir() }}" class="no-js scroll-smooth" style="scroll-padding-top: 88px;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B0A12">
    {{-- Filet de sécurité : si app.js ne s'exécute pas (erreur, bloqueur), le contenu .reveal réapparaît. --}}
    <script @nonce>document.documentElement.classList.remove('no-js');setTimeout(function(){if(!window.digiverseReady)document.documentElement.classList.add('no-js')},3000)</script>
    <title>@yield('title') — Digiverse</title>
    <meta name="description" content="@yield('meta_description')">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/digiverse-icon-180.png') }}">
    <script @nonce>
        window.digiverseI18n = {{ Js::from(['openMenu' => __('Ouvrir le menu'), 'closeMenu' => __('Fermer le menu')]) }};
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-text antialiased">

    @include('partials.landing.navbar')

    <main id="contenu" tabindex="-1">
        @include('partials.page-hero', [
            'crumbs'  => [[__('Accueil'), Locales::route('home')], [$legalTitle, null]],
            'eyebrow' => $legalBadge,
            'title'   => $legalTitle,
            'meta'    => e(__('Dernière mise à jour :')).' '.$legalUpdated,
            'narrow'  => true,
        ])

        <div class="mx-auto max-w-3xl px-4 py-16 sm:px-8 lg:py-20">
            <div class="card shadow-soft prose-legal p-7 sm:p-12">
                @yield('content')
            </div>

            <nav aria-label="{{ __('Légal') }}" class="mt-10 flex flex-wrap justify-center gap-x-6 text-sm [&>a]:inline-flex [&>a]:min-h-11 [&>a]:items-center">
                <a href="{{ Locales::route('legal.mentions') }}" class="link-quiet">{{ __('Mentions légales') }}</a>
                <a href="{{ Locales::route('legal.cgu') }}" class="link-quiet">{{ __('Conditions d\'utilisation') }}</a>
                <a href="{{ Locales::route('legal.privacy') }}" class="link-quiet">{{ __('Politique de confidentialité') }}</a>
                <a href="{{ Locales::route('legal.security') }}" class="link-quiet">{{ __('Sécurité') }}</a>
                <a href="{{ Locales::route('legal.rgpd') }}" class="link-quiet">RGPD</a>
            </nav>
        </div>
    </main>

    @include('partials.landing.footer')
    @include('partials.landing.floating')
    @include('partials.analytics')
</body>
</html>
