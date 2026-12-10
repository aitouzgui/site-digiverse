@php
    $values = [
        ['target',  __('Rigueur'),   __('Un logiciel doit pouvoir durer dix ans. Sécurité, sauvegardes, droits d’accès et conformité sont posés dès la conception.')],
        ['sparkle', __('Sobriété'),  __('Rien qui ne serve pas. Des interfaces claires que vos équipes adoptent sans résistance.')],
        ['users',   __('Proximité'), __('Petites équipes, décisions rapides, dialogue direct. Vous parlez à ceux qui construisent.')],
    ];
    $bars = [__('Casablanca'), __('Marrakech'), __('Agadir'), __('El Jadida')];
@endphp
    <!-- ============================================ -->
    <!-- POURQUOI DIGIVERSE -->
    <!-- ============================================ -->
    <section id="pourquoi" class="hero-ink on-ink relative overflow-hidden py-16 text-white sm:py-24 lg:py-32" aria-labelledby="pourquoi-title">
        <div class="relative mx-auto max-w-7xl px-4 sm:px-8">
            <div class="max-w-3xl">
                <p class="eyebrow reveal">06 · {{ __('Pourquoi Digiverse') }}</p>
                <h2 id="pourquoi-title" class="h-section reveal mt-5" style="--d:1">{{ __(':n ans d’expertise, trois principes.', ['n' => now()->year - config('site.since')]) }}</h2>
            </div>

            <div class="mt-14 grid gap-5 md:grid-cols-3">
                @foreach ($values as $i => [$icon, $title, $text])
                <div class="reveal card-ink relative overflow-hidden p-7" style="--d:{{ $i }}">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/5 text-signal">@include('partials.icon', ['name' => $icon, 'class' => 'w-5 h-5'])</span>
                    <h3 class="mt-6 font-display text-2xl font-semibold">{{ $title }}</h3>
                    <p class="mt-3 leading-relaxed text-ink-300">{{ $text }}</p>
                </div>
                @endforeach
            </div>

            {{-- Ancrage marocain --}}
            <div class="reveal card-ink mt-5 grid gap-8 p-7 sm:p-10 lg:grid-cols-[1fr_1.2fr] lg:items-center">
                <div>
                    <p class="mono text-xs uppercase tracking-[.08em] text-signal">{{ __('Ancrage marocain') }}</p>
                    <h3 class="mt-3 font-display text-3xl font-bold">{{ __('Avocatique X, au quotidien dans les barreaux') }}</h3>
                    <p class="mt-4 leading-relaxed text-ink-300">{{ __('Des cabinets d’affaires, de droit bancaire, des assurances, du pénal et du civil utilisent Avocatique X chaque jour. Conformité fiscale marocaine, interface arabe / français, intégration Mahakim.ma et assistance par téléphone, à distance ou sur site.') }}</p>
                </div>
                <ul class="grid grid-cols-2 gap-3">
                    @foreach ($bars as $city)
                    <li class="flex items-center gap-3 rounded-2xl border border-ink-800 bg-ink-950/60 px-4 py-4">
                        <span class="text-signal">@include('partials.icon', ['name' => 'pin', 'class' => 'w-5 h-5'])</span>
                        <span><span class="block text-xs text-ink-400">{{ __('Barreau de') }}</span><span class="block font-semibold">{{ $city }}</span></span>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
