@php
    $years = now()->year - config('site.since');
    $stats = [
        [config('site.since'), __('Entreprise marocaine'), __('Fondée à Casablanca, au service des organisations marocaines et africaines.')],
        [$years, __('ans d’expertise'), __('Une expérience informatique continue, du logiciel métier à l’IA.')],
        [count(\App\Support\SeoPages::PAGES), __('produits & services'), __('Du cabinet d’avocats à l’hôtel, chacun pensé pour son métier.')],
        [48, __('heures pour répondre'), __('Chaque message est lu, chaque demande reçoit une réponse.')],
    ];
@endphp
    <!-- ============================================ -->
    <!-- MISSION -->
    <!-- ============================================ -->
    <section id="mission" class="bg-paper py-16 sm:py-24 lg:py-32" aria-labelledby="mission-title">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-8 lg:grid-cols-[1fr_1.05fr] lg:gap-20">
            <div>
                <p class="eyebrow reveal">01 · {{ __('Notre mission') }}</p>
                <h2 id="mission-title" class="h-section reveal mt-5 text-text" style="--d:1">{{ __('La technologie au service des organisations qui refusent l’approximation.') }}</h2>
                <p class="lead reveal mt-6 max-w-xl text-muted" style="--d:2">{{ __('Technologie, intelligence artificielle et automatisation n’ont de valeur que si elles font gagner du temps, de la productivité et de la sérénité. C’est la seule mesure que nous retenons.') }}</p>
                <ul class="reveal mt-8 flex flex-wrap gap-2" style="--d:3">
                    @foreach ([__('Logiciels métier'), __('Vote électronique'), __('LegalTech'), __('Digitalisation'), __('Intégration de l’IA'), __('Hôtellerie digitale')] as $chip)
                    <li class="mono rounded-full border border-line bg-white px-3 py-1.5 text-xs uppercase tracking-[.06em] text-muted">{{ $chip }}</li>
                    @endforeach
                </ul>
            </div>

            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach ($stats as $i => [$value, $label, $text])
                <div class="reveal card shadow-soft relative flex flex-col overflow-hidden p-6 sm:p-7" style="--d:{{ $i + 1 }}">
                    <span class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-signal to-rose" aria-hidden="true"></span>
                    <dt class="order-2 mt-2 font-semibold text-text">{{ $label }}</dt>
                    <dd class="order-1 font-display text-5xl font-bold tracking-tight text-text"><span class="mono count" data-count="{{ $value }}" @if ($i === 0) data-plain @endif dir="ltr">{{ $value }}</span></dd>
                    <dd class="order-3 mt-3 text-sm leading-relaxed text-muted">{{ $text }}</dd>
                </div>
                @endforeach
            </dl>
        </div>
    </section>
