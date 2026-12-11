{{--
    Google Analytics 4 avec consentement préalable (RGPD / loi 09-08) :
    gtag.js n'est chargé qu'après un clic sur « Accepter ». Le choix est mémorisé
    dans localStorage et peut être modifié via tout élément [data-cookie-settings].
    Inactif tant qu'aucun ID de mesure n'est défini (back office › Paramètres, ou GOOGLE_ANALYTICS_ID).
--}}
@if ($gaId = \App\Support\GoogleAnalytics::measurementId())
    <div id="cookie-banner" class="fixed bottom-4 start-4 end-4 z-[10000] hidden sm:end-auto sm:max-w-md" role="dialog" aria-live="polite" aria-labelledby="cookie-banner-title">
        <div class="card-ink on-ink p-5 text-white shadow-2xl shadow-black/40">
            <p id="cookie-banner-title" class="mono text-xs uppercase tracking-[.1em] text-signal">{{ __('Mesure d’audience') }}</p>
            <p class="mt-2 text-sm leading-relaxed text-ink-300">
                {{ __('Avec votre accord, nous utilisons Google Analytics pour mesurer la fréquentation du site et l’améliorer. Aucune donnée n’est collectée si vous refusez.') }}
                <a href="{{ Locales::route('legal.privacy') }}" class="font-medium text-white underline underline-offset-2 hover:text-signal">{{ __('En savoir plus') }}</a>
            </p>
            <div class="mt-4 flex gap-2">
                <button type="button" data-cookie-choice="denied" class="btn btn-ghost-ink flex-1 !min-h-10 text-sm">{{ __('Refuser') }}</button>
                <button type="button" data-cookie-choice="granted" class="btn btn-signal flex-1 !min-h-10 text-sm">{{ __('Accepter') }}</button>
            </div>
        </div>
    </div>

    <script @nonce>
        (() => {
            const GA_ID = @js($gaId);
            const KEY = 'digiverse_analytics_consent';
            const banner = document.getElementById('cookie-banner');
            // Classe sur <body> : sur mobile, le CSS masque les boutons flottants tant que le bandeau est ouvert.
            const showBanner = (open) => {
                banner.classList.toggle('hidden', !open);
                document.body.classList.toggle('cookie-banner-open', open);
            };
            // Conversions à remonter après redirection (formulaires démo / contact).
            const pendingEvents = @js(array_values(array_filter([
                session('demo_success') ? ['generate_lead', ['form' => 'demo']] : null,
                session('contact_success') ? ['generate_lead', ['form' => 'contact']] : null,
            ])));

            const read = () => { try { return localStorage.getItem(KEY); } catch (e) { return null; } };
            const write = (v) => { try { localStorage.setItem(KEY, v); } catch (e) {} };

            let loaded = false;
            function load() {
                if (loaded) return;
                loaded = true;
                window.dataLayer = window.dataLayer || [];
                window.gtag = function () { dataLayer.push(arguments); };
                gtag('js', new Date());
                gtag('config', GA_ID, { anonymize_ip: true });
                pendingEvents.forEach(([name, params]) => gtag('event', name, params));
                const s = document.createElement('script');
                s.async = true;
                s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(GA_ID);
                document.head.appendChild(s);
            }

            // Retrait du consentement : supprime les cookies _ga* puis recharge pour décharger gtag.
            function revoke() {
                document.cookie.split(';').map((c) => c.split('=')[0].trim()).filter((n) => n.startsWith('_ga'))
                    .forEach((name) => {
                        const host = location.hostname;
                        [host, '.' + host, '.' + host.split('.').slice(-2).join('.')].forEach((domain) => {
                            document.cookie = `${name}=; Max-Age=0; path=/; domain=${domain}`;
                        });
                        document.cookie = `${name}=; Max-Age=0; path=/`;
                    });
                if (loaded) location.reload();
            }

            banner.querySelectorAll('[data-cookie-choice]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const choice = btn.dataset.cookieChoice;
                    write(choice);
                    showBanner(false);
                    choice === 'granted' ? load() : revoke();
                });
            });

            document.querySelectorAll('[data-cookie-settings]').forEach((el) => {
                el.addEventListener('click', (e) => { e.preventDefault(); showBanner(true); });
            });

            const consent = read();
            if (consent === 'granted') load();
            else if (consent !== 'denied') showBanner(true);
        })();
    </script>
@endif
