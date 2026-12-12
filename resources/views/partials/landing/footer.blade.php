@php
    use App\Support\SeoPages;
    // Ancres de la page d'accueil : relatives sur l'accueil, absolues ailleurs (pages produit, blog).
    $anchorBase ??= Locales::isHome() ? '' : Locales::route('home');
    $linkClass = 'tap text-sm text-ink-400 hover:text-white transition';
    $socialIcons = [
        'linkedin'  => '<path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.86 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.73V1.73C24 .77 23.2 0 22.22 0z"/>',
        'facebook'  => '<path d="M24 12.07C24 5.44 18.63.07 12 .07S0 5.44 0 12.07c0 5.99 4.39 10.95 10.13 11.85v-8.38H7.08v-3.47h3.05V9.43c0-3.01 1.79-4.67 4.53-4.67 1.31 0 2.69.24 2.69.24v2.95h-1.51c-1.49 0-1.96.93-1.96 1.87v2.25h3.33l-.53 3.47h-2.8v8.38C19.61 23.03 24 18.06 24 12.07z"/>',
        'instagram' => '<path d="M12 2.16c3.2 0 3.58.01 4.85.07 3.25.15 4.77 1.69 4.92 4.92.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.15 3.23-1.66 4.77-4.92 4.92-1.27.06-1.64.07-4.85.07s-3.58-.01-4.85-.07c-3.26-.15-4.77-1.7-4.92-4.92-.06-1.27-.07-1.64-.07-4.85s.01-3.58.07-4.85C2.38 3.92 3.9 2.38 7.15 2.23 8.42 2.17 8.8 2.16 12 2.16zM12 0C8.74 0 8.33.01 7.05.07 2.7.27.27 2.69.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.2 4.36 2.62 6.78 6.98 6.98 1.28.06 1.69.07 4.95.07s3.67-.01 4.95-.07c4.35-.2 6.78-2.62 6.98-6.98.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.2-4.35-2.62-6.78-6.98-6.98C15.67.01 15.26 0 12 0zm0 5.84a6.16 6.16 0 1 0 0 12.32 6.16 6.16 0 0 0 0-12.32zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.41-11.85a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88z"/>',
    ];
@endphp
    <!-- ============================================ -->
    <!-- FOOTER -->
    <!-- ============================================ -->
    <footer class="on-ink relative overflow-hidden bg-ink-950 text-white">
        <!-- Appel à l'action final -->
        <div class="border-b border-white/[.07]">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-16 sm:px-8 lg:flex-row lg:items-center lg:justify-between lg:py-20">
                <p class="h-section max-w-3xl">{{ __('Travaillons ensemble.') }}</p>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <a href="{{ $anchorBase }}#demo" class="btn btn-signal">{{ __('Parler à un expert') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])</a>
                    <a href="mailto:{{ config('site.email') }}" class="btn btn-ghost-ink">{{ config('site.email') }}</a>
                </div>
            </div>
        </div>
        <div class="mx-auto max-w-7xl px-4 pb-36 pt-16 sm:px-8 sm:pb-16">
            <div class="grid grid-cols-2 gap-8 md:grid-cols-3 lg:grid-cols-5 lg:gap-12">
                <!-- Marque -->
                <div class="col-span-2 md:col-span-3 lg:col-span-1">
                    <a href="{{ Locales::route('home') }}" class="mb-4 flex items-center gap-2.5">
                        <img src="{{ asset('assets/images/digiverse-icon-128.png') }}" alt="" class="h-9 w-9">
                        <span dir="ltr" class="font-display text-[1.6rem] font-extrabold">Digi<span class="text-signal">Verse</span></span>
                    </a>
                    <p class="mb-4 text-sm leading-relaxed text-ink-400">{{ __('L’intelligence appliquée aux problèmes d’aujourd’hui. Entreprise marocaine depuis :year.', ['year' => config('site.since')]) }}</p>
                    @if (config('site.social'))
                    <div class="flex items-center gap-2.5">
                        @foreach (config('site.social') as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-white/5 text-ink-400 transition hover:bg-white/10 hover:text-white" aria-label="{{ __('Digiverse sur :network', ['network' => ucfirst($network)]) }}">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">{!! $socialIcons[$network] ?? '' !!}</svg>
                        </a>
                        @endforeach
                    </div>
                    @endif
                </div>

                <!-- Produits -->
                <div>
                    <h2 class="mono mb-5 text-xs uppercase tracking-[.1em] text-signal">{{ __('Produits') }}</h2>
                    <ul class="tap-list space-y-3">
                        @foreach (SeoPages::featured() as $key)
                        <li><a href="{{ SeoPages::url($key) }}" class="{{ $linkClass }}">{{ SeoPages::content($key)['menu'] }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <!-- Solutions juridiques et services -->
                <div>
                    <h2 class="mono mb-5 text-xs uppercase tracking-[.1em] text-signal">{{ __('Aussi') }}</h2>
                    <ul class="tap-list space-y-3">
                        @foreach (SeoPages::featured(false) as $key)
                        <li><a href="{{ SeoPages::url($key) }}" class="{{ $linkClass }}">{{ SeoPages::content($key)['menu'] }}</a></li>
                        @endforeach
                        <li><a href="{{ $anchorBase }}#offres" class="{{ $linkClass }}">{{ __('Offres Hotel OS') }}</a></li>
                        @if (config('site.boutique_url'))
                        <li><a href="{{ config('site.boutique_url') }}" target="_blank" rel="noopener" class="{{ $linkClass }}">{{ __('Boutique en ligne') }} <span aria-hidden="true">↗</span></a></li>
                        @endif
                    </ul>
                </div>

                <!-- Entreprise -->
                <div>
                    <h2 class="mono mb-5 text-xs uppercase tracking-[.1em] text-signal">{{ __('Entreprise') }}</h2>
                    <ul class="tap-list space-y-3">
                        <li><a href="{{ Locales::route('about') }}" class="{{ $linkClass }}">{{ __('À propos') }}</a></li>
                        <li><a href="{{ $anchorBase }}#secteurs" class="{{ $linkClass }}">{{ __('Secteurs') }}</a></li>
                        <li><a href="{{ $anchorBase }}#methode" class="{{ $linkClass }}">{{ __('Notre méthode') }}</a></li>
                        <li><a href="{{ Locales::route('about') }}#carrieres" class="{{ $linkClass }}">{{ __('Carrières') }}</a></li>
                        @if (\App\Models\Post::hasPublished())
                        <li><a href="{{ Locales::route('blog.index') }}" class="{{ $linkClass }}">{{ __('Actualités') }}</a></li>
                        @endif
                        <li><a href="{{ $anchorBase }}#faq" class="{{ $linkClass }}">FAQ</a></li>
                        <li><a href="{{ $anchorBase }}#contact" class="{{ $linkClass }}">{{ __('Contact') }}</a></li>
                    </ul>
                </div>

                <!-- Légal -->
                <div>
                    <h2 class="mono mb-5 text-xs uppercase tracking-[.1em] text-signal">{{ __('Légal') }}</h2>
                    <ul class="tap-list space-y-3">
                        <li><a href="{{ Locales::route('legal.mentions') }}" class="{{ $linkClass }}">{{ __('Mentions légales') }}</a></li>
                        <li><a href="{{ Locales::route('legal.cgu') }}" class="{{ $linkClass }}">{{ __('Conditions d’utilisation') }}</a></li>
                        <li><a href="{{ Locales::route('legal.privacy') }}" class="{{ $linkClass }}">{{ __('Politique de confidentialité') }}</a></li>
                        <li><a href="{{ Locales::route('legal.security') }}" class="{{ $linkClass }}">{{ __('Sécurité') }}</a></li>
                        <li><a href="{{ Locales::route('legal.rgpd') }}" class="{{ $linkClass }}">{{ __('Données personnelles') }}</a></li>
                        @if (\App\Support\GoogleAnalytics::measurementId())
                        <li><button type="button" data-cookie-settings class="{{ $linkClass }}">{{ __('Gérer les cookies') }}</button></li>
                        @endif
                    </ul>
                </div>
            </div>

            <!-- Barre du bas -->
            <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-8 sm:flex-row">
                <p class="text-sm text-ink-400">{{ __('© :year Digiverse — Entreprise marocaine. Tous droits réservés.', ['year' => now()->year]) }}</p>
                <div class="flex flex-col items-center gap-1.5 text-xs text-ink-400 sm:items-end">
                    <div class="flex flex-wrap justify-center gap-x-4 gap-y-1 sm:justify-end">
                        @if (config('site.phone'))
                        <a href="tel:{{ \App\Support\Phone::tel(config('site.phone')) }}" dir="ltr" class="tap transition hover:text-white">{{ config('site.phone') }}</a>
                        @endif
                        <a href="mailto:{{ config('site.email') }}" class="tap transition hover:text-white">{{ config('site.email') }}</a>
                    </div>
                    <span class="text-center sm:text-end">{{ \App\Support\SiteSettings::address() }} · {{ __('Conçu avec précision.') }}</span>
                </div>
            </div>
        </div>
    </footer>
