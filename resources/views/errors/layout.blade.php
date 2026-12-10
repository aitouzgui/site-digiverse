{{--
    Gabarit commun des pages d'erreur (404, 403, 419, 429, 500, 503).
    Rendu hors route : chaque page fixe d’abord la langue (Locales::fromUrl()),
    AVANT de traduire les textes qu'elle passe ici (sinon ils restent en français sous /ar).
    $code, $title, $message, $hint (ligne de la fiche), $tone (err|warn), $actions ([[url, libellé, primaire?]]),
    $safe : page servie quand l'application est en panne (500/503) → rien qui dépende de la base.
--}}
@php
    $safe ??= false;
    $tone ??= 'err';
    $home = rescue(fn () => Locales::route('home'), url('/'), report: false);
    $actions ??= [[$home, __('Retour à l\'accueil'), true], [$home.'#contact', __('Nous contacter'), false]];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ Locales::dir() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B0A12">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — {{ config('site.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="hero-ink on-ink relative isolate flex min-h-screen flex-col overflow-x-hidden text-white antialiased">

    <header class="px-3 pt-3 sm:px-5">
        <div class="nav-shell mx-auto flex h-14 max-w-5xl items-center justify-between gap-4 rounded-full border border-white/10 bg-ink-950/70 ps-4 pe-2 backdrop-blur">
            <a href="{{ $home }}" class="flex items-center gap-2" aria-label="{{ __(':name — accueil', ['name' => config('site.name')]) }}">
                <img src="{{ asset('assets/images/digiverse-icon-128.png') }}" alt="" width="32" height="32" class="h-8 w-8">
                <span dir="ltr" class="font-display text-2xl font-extrabold leading-none">Digi<span class="text-signal">Verse</span></span>
            </a>
            <a href="{{ $home }}" class="btn btn-ghost-ink !min-h-10 !px-4 text-sm">{{ __('Retour au site') }}</a>
        </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-20">
        <div class="mx-auto max-w-xl text-center">
            {{-- Fiche « dossier » --}}
            <div class="mx-auto w-full max-w-[300px] -rotate-2 rounded-2xl bg-paper p-5 text-start text-text shadow-2xl" aria-hidden="true">
                <div class="flex items-center justify-between">
                    <span class="mono text-[11px] uppercase text-muted">{{ __('Requête') }}</span>
                    <span class="status status-{{ $tone }}">{{ $code }}</span>
                </div>
                <p class="mt-2 font-display text-lg font-semibold">{{ $title }}</p>
                <div class="perforation my-4"></div>
                <p class="text-sm text-muted">{{ $hint }}</p>
                <p class="mono mt-1.5 truncate text-xs" dir="ltr">{{ request()->method() }} {{ \Illuminate\Support\Str::limit('/'.ltrim(request()->path(), '/'), 40) }} → {{ $code }}</p>
            </div>

            <p class="mono mt-12 text-sm text-signal" aria-hidden="true" dir="ltr">{{ $code }}</p>
            <h1 class="h-section mt-3">{{ $title }}</h1>
            <p class="lead mt-5 text-ink-300">{{ $message }}</p>

            <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                @foreach ($actions as [$url, $label, $primary])
                    <a href="{{ $url }}" class="btn {{ $primary ? 'btn-signal' : 'btn-ghost-ink' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </main>

    <footer class="border-t border-white/[.07] py-6 text-center text-sm text-ink-400">
        {{ __('© :year :name — Entreprise marocaine.', ['year' => now()->year, 'name' => config('site.name')]) }}
    </footer>

    @unless ($safe)
        @include('partials.analytics')
    @endunless
</body>
</html>
