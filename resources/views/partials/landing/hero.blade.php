@php
    // Constellation des produits (repère 480 × 400, mêmes données que la scène 3D resources/js/hero3d.js).
    // Le noyau « digiverse » est au centre, les produits sur une ellipse autour de lui.
    // Les cartes flottantes occupent les coins haut-gauche et bas-droit : quand elles sont
    // affichées, la constellation se resserre (scale sur le SVG, world.scale en 3D) et l'ellipse
    // est tournée pour que ces coins tombent entre deux produits. Rayons limités pour que les
    // libellés, centrés sur leur point, restent dans le cadre sur téléphone.
    $core = ['digiverse', 240, 195, 'Digiverse'];
    $orbit = [ // sens horaire, en partant du haut
        'avocatique' => __('Avocatique X'),
        'vote'       => __('Vote électronique'),
        'ia'         => __('Intelligence artificielle'),
        'hotel'      => __('Hotel OS'),
        'sur-mesure' => __('Sur-mesure'),
        'web'        => __('Avocatique Web'),
    ];
    [$rx, $ry, $startAngle] = [156, 130, -95];
    $hubs = [$core[0] => [$core[1], $core[2], $core[3]]];
    $i = 0;
    foreach ($orbit as $key => $label) {
        $a = deg2rad($startAngle + $i++ * 360 / count($orbit));
        $hubs[$key] = [round(240 + cos($a) * $rx), round(195 + sin($a) * $ry), $label];
    }
    $keys = array_keys($orbit);
    $routes = array_map(fn ($k) => ['digiverse', $k], $keys);
    foreach ($keys as $n => $k) { $routes[] = [$k, $keys[($n + 1) % count($keys)]]; }
    $hubsData = [];
    foreach ($hubs as $k => $h) { $hubsData[] = [$k, $h[0], $h[1], $h[2]]; }
    $ticker = [__('Avocatique X'), __('Vote électronique'), __('Hotel OS'), __('Intelligence artificielle'), __('Avocatique Web'), __('Digiveille'), __('Solutions RAD'), __('Applications sur-mesure'), __('Connexion Mahakim.ma'), __('Facturation conforme')];
@endphp
    <!-- ============================================ -->
    <!-- HERO -->
    <!-- ============================================ -->
    <header id="hero" class="hero-ink on-ink relative isolate overflow-hidden text-white">

        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 pb-10 pt-28 sm:px-8 lg:grid-cols-[1fr_1.1fr] lg:gap-6 lg:pb-16 lg:pt-36">
            <!-- Texte -->
            <div class="relative z-10 max-w-2xl">
                <p class="eyebrow intro">{{ __('Entreprise marocaine · depuis :year', ['year' => config('site.since')]) }}</p>
                @php
                    $heroTag ??= 'h1';
                    // Ce que nous faisons et pour qui. « :mot » marque le mot souligné : sa place
                    // dans la phrase dépend de la langue, d'où un seul texte à traduire.
                    [$heroBefore, $heroAfter] = explode(':mot', __('Logiciels :mot pour avocats, hôtels et ordres professionnels'), 2) + ['', ''];
                @endphp
                <{{ $heroTag }} class="h-display intro mt-6" style="--d:1">
                    {{ $heroBefore }}<span class="relative inline-block text-signal">{{ __('métier') }}<svg class="absolute -bottom-2 start-0 h-3 w-full text-signal/60" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true"><path class="draw-path" style="--len:320" d="M2 9 C 80 2, 160 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg></span>{{ $heroAfter }}
                </{{ $heroTag }}>
                <p class="lead intro mt-7 max-w-xl text-ink-300" style="--d:2">
                    {{ __('Avocatique X pour les cabinets d’avocats, Hotel OS pour les hôtels, le vote électronique pour les ordres et les associations, et des applications sur-mesure avec IA pour les entreprises, au Maroc et en Afrique.') }}
                </p>
                <div class="intro mt-9 flex flex-col gap-3 sm:flex-row sm:items-center" style="--d:3">
                    <a href="#demo" class="btn btn-signal">
                        {{ __('Parler à un expert') }}
                        @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])
                    </a>
                    <a href="#produits" class="btn btn-ghost-ink">{{ __('Découvrir nos produits') }}</a>
                </div>
                <ul class="intro mt-9 flex flex-wrap gap-x-6 gap-y-3 text-sm text-ink-300" style="--d:4">
                    @foreach ([__(':n ans d’expertise', ['n' => now()->year - config('site.since')]), __('Interfaces arabe / français'), __('Réponse sous 48 h')] as $item)
                    <li class="flex items-center gap-2">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-signal/15 text-signal">@include('partials.icon', ['name' => 'check', 'class' => 'w-3 h-3', 'stroke' => 3])</span>
                        {{ $item }}
                    </li>
                    @endforeach
                </ul>
            </div>

            <!-- Visuel : constellation des produits (3D si l'appareil le permet, sinon SVG) -->
            <div id="hero-visual" class="relative mx-auto aspect-[6/5] w-full max-w-[620px] lg:max-w-none" aria-hidden="true">
                {{-- scale : même règle que world.scale dans hero3d.js (cartes visibles en sm–lg et à partir de xl). --}}
                <svg class="hero-map-fallback absolute inset-0 h-full w-full sm:scale-[.7] lg:scale-100 xl:scale-[.7]" viewBox="-20 -20 520 440" fill="none">
                    <defs>
                        <linearGradient id="routeGrad" x1="0" x2="1" y1="0" y2="1">
                            <stop offset="0" style="stop-color: var(--color-signal)"/><stop offset="1" stop-color="#9B4DCA"/>
                        </linearGradient>
                        <radialGradient id="hubGlow"><stop offset="0" style="stop-color: var(--color-signal)" stop-opacity=".55"/><stop offset="1" style="stop-color: var(--color-signal)" stop-opacity="0"/></radialGradient>
                    </defs>
                    <ellipse cx="240" cy="195" rx="{{ $rx }}" ry="{{ $ry }}" stroke="#2C2A3B" stroke-width="1.5" stroke-dasharray="3 6"/>
                    @foreach ($routes as $i => [$a, $b])
                        @php
                            [$x1, $y1] = $hubs[$a]; [$x2, $y2] = $hubs[$b];
                            $mx = ($x1 + $x2) / 2; $my = ($y1 + $y2) / 2 - hypot($x2 - $x1, $y2 - $y1) * ($a === 'digiverse' ? 0.12 : 0.22);
                            $d = "M{$x1} {$y1} Q{$mx} {$my} {$x2} {$y2}";
                        @endphp
                        @if ($a === 'digiverse')
                        <path class="draw-path" style="--len:400; transition-delay: {{ 300 + $i * 150 }}ms" d="{{ $d }}" stroke="url(#routeGrad)" stroke-width="2" stroke-linecap="round"/>
                        <circle r="3.5" fill="#FFB3D9">
                            <animateMotion dur="{{ 3 + ($i % 3) }}s" begin="{{ $i * 0.4 }}s" repeatCount="indefinite" path="{{ $d }}"/>
                        </circle>
                        @endif
                    @endforeach
                    @foreach ($hubs as $key => [$x, $y, $label])
                        @php $isCore = $key === 'digiverse'; @endphp
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $isCore ? 48 : 22 }}" fill="url(#hubGlow)"/>
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $isCore ? 9 : 5 }}" fill="#0B0A12" style="stroke: var(--color-signal)" stroke-width="2.5"/>
                        @unless ($isCore)
                        {{-- Centré au-dessus (moitié haute) ou en dessous (moitié basse) du point : le libellé reste
                             dans le cadre sur téléphone, quel que soit le sens d'écriture. --}}
                        <text x="{{ $x }}" y="{{ $y <= $core[2] ? $y - 14 : $y + 24 }}" fill="#B9B6CA" font-size="13" font-family="JetBrains Mono, Cairo Variable, monospace" text-anchor="middle">{{ $label }}</text>
                        @endunless
                    @endforeach
                </svg>
                <canvas id="hero-canvas" data-hubs="{{ json_encode($hubsData, JSON_UNESCAPED_UNICODE) }}" data-routes="{{ json_encode($routes) }}"></canvas>
                <div id="hero-labels" class="pointer-events-none absolute inset-0"></div>

                <!-- Carte : alertes d'audiences (Avocatique X) -->
                <div class="card-ink float-animation absolute -bottom-2.5 -right-6 hidden w-[min(260px,78%)] p-4 shadow-2xl sm:block lg:hidden xl:block">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-xs font-semibold text-white"><span class="live-dot"></span>{{ __('Audiences synchronisées') }}</span>
                        <span class="mono text-[11px] text-ink-400" dir="ltr">MAHAKIM.MA</span>
                    </div>
                    <ul class="mt-3 space-y-2.5 text-sm">
                        <li class="flex items-center justify-between gap-3"><span class="text-ink-300">{{ __('Tribunal de commerce') }}</span><span class="status status-warn">J-3</span></li>
                        <li class="flex items-center justify-between gap-3"><span class="text-ink-300">{{ __('Cour d’appel') }}</span><span class="status status-go">{{ __('Demain') }}</span></li>
                    </ul>
                    <p class="perforation mt-3 pt-3 text-[11px] text-ink-400">Avocatique X · {{ __('valeurs d’exemple') }}</p>
                </div>

                <!-- Carte : scrutin en cours (vote électronique) -->
                <div class="card-ink float-animation-slow absolute left-0 -top-10 hidden w-[220px] p-4 shadow-2xl xl:block">
                    <p class="text-xs font-semibold text-ink-300">{{ __('Scrutin en cours') }}</p>
                    <p class="mt-2 font-display text-3xl font-bold text-white"><span class="mono count" data-count="78" dir="ltr">78</span> <span class="text-sm font-medium text-ink-400">%</span></p>
                    <p class="mt-1 text-xs text-ink-400">{{ __('de participation') }} · {{ __('valeurs d’exemple') }}</p>
                    <div class="mt-3 flex items-center gap-2 rounded-lg bg-[#3DDC84]/10 px-2.5 py-1.5 text-xs font-medium text-[#3DDC84]">
                        @include('partials.icon', ['name' => 'shield', 'class' => 'w-3.5 h-3.5', 'stroke' => 2.5])
                        {{ __('Bulletins chiffrés de bout en bout') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Bandeau défilant des produits -->
        <div class="ticker relative border-y border-white/[.07] bg-ink-950/60 py-4" aria-hidden="true">
            <div class="ticker-track">
                @foreach ([0, 1] as $copy)
                    @foreach ($ticker as $item)
                    <span class="mono flex items-center gap-6 px-3 text-sm uppercase tracking-[.08em] text-ink-400">
                        {{ $item }} <span class="text-signal">◆</span>
                    </span>
                    @endforeach
                @endforeach
            </div>
        </div>
    </header>
