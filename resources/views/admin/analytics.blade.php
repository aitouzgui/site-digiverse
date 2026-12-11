@extends('admin.layout')

@section('title', 'Statistiques du site')

@use('App\Support\GoogleAnalytics')

@section('content')
    @php
        $fmt = fn ($n) => number_format((float) $n, 0, ',', ' ');
        $duration = fn ($s) => sprintf('%d min %02d s', intdiv((int) round($s), 60), (int) round($s) % 60);
        $channelLabels = [
            'Direct' => 'Accès direct', 'Organic Search' => 'Recherche naturelle', 'Paid Search' => 'Recherche payante',
            'Referral' => 'Sites référents', 'Organic Social' => 'Réseaux sociaux', 'Paid Social' => 'Réseaux sociaux (payant)',
            'Email' => 'Email', 'Unassigned' => 'Non attribué', 'Organic Video' => 'Vidéo', 'Display' => 'Display',
            'Cross-network' => 'Multi-réseaux', 'Organic Shopping' => 'Shopping', 'Paid Other' => 'Autre (payant)',
        ];
        $deviceLabels = ['desktop' => 'Ordinateur', 'mobile' => 'Mobile', 'tablet' => 'Tablette', 'smart tv' => 'TV'];
    @endphp

    {{-- Période --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <nav class="flex gap-1" aria-label="Période">
            @foreach (GoogleAnalytics::PERIODS as $value => $label)
                <a href="{{ route('admin.analytics', ['days' => $value]) }}"
                   @class([
                       'whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium transition',
                       'bg-gray-900 text-white' => $days === $value,
                       'text-gray-600 hover:bg-white hover:text-gray-900' => $days !== $value,
                   ])
                   @if ($days === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @if ($configured)
            <div class="flex flex-wrap items-center gap-3 text-sm text-gray-500">
                @if ($realtime !== null)
                    <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 ring-1 ring-gray-200">
                        <span class="relative flex h-2 w-2" aria-hidden="true">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                        </span>
                        <span><strong class="tabular-nums text-gray-900">{{ $realtime }}</strong> actif{{ $realtime > 1 ? 's' : '' }} en ce moment</span>
                    </span>
                @endif
                @if ($report)
                    <span title="Les données sont mises en cache 15 minutes">Mis à jour {{ \Illuminate\Support\Carbon::parse($report['fetched_at'])->diffForHumans() }}</span>
                @endif
                <a href="{{ route('admin.analytics', ['days' => $days, 'refresh' => 1]) }}" class="font-medium text-primary-700 hover:text-primary-800">Actualiser</a>
            </div>
        @endif
    </div>

    @if (! $configured)
        <div class="mt-6 rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
            <svg class="mx-auto h-10 w-10 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            <h2 class="mt-4 font-semibold text-gray-900">Connectez Google Analytics</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">Renseignez l’ID de propriété GA4 et la clé d’un compte de service pour afficher ici la fréquentation du site.</p>
            <a href="{{ route('admin.settings.edit') }}" class="mt-5 inline-flex rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Configurer</a>
        </div>
    @elseif ($error && ! $report)
        <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
            <p class="font-medium">Impossible de récupérer les statistiques Google Analytics.</p>
            <p class="mt-1 break-words">{{ $error }}</p>
            <a href="{{ route('admin.settings.edit') }}" class="mt-3 inline-block font-medium underline">Vérifier les paramètres</a>
        </div>
    @else
        @php
            $k = $report['kpis'];
            $tiles = [
                ['label' => 'Utilisateurs',        'kpi' => $k['activeUsers'],            'display' => $fmt($k['activeUsers']['value'])],
                ['label' => 'Sessions',            'kpi' => $k['sessions'],               'display' => $fmt($k['sessions']['value'])],
                ['label' => 'Pages vues',          'kpi' => $k['screenPageViews'],        'display' => $fmt($k['screenPageViews']['value'])],
                // Taux : l'écart s'exprime en points (61 % → 64 % = +3 pts), pas en pourcentage relatif.
                ['label' => 'Taux d’engagement',   'kpi' => $k['engagementRate'],         'display' => number_format($k['engagementRate']['value'] * 100, 1, ',', ' ').' %', 'points' => true],
                ['label' => 'Durée moy. session',  'kpi' => $k['averageSessionDuration'], 'display' => $duration($k['averageSessionDuration']['value'])],
                ['label' => 'Leads (formulaires)', 'kpi' => $k['leads'],                  'display' => $fmt($k['leads']['value']),
                 'note' => 'Visiteurs ayant accepté les cookies uniquement : le total réel est dans « Demandes de démo » et « Messages ».'],
            ];

            // Courbe : utilisateurs par jour.
            $daily = $report['daily'];
            $peak = max(1, max(array_column($daily, 'users')));
            $magnitude = 10 ** floor(log10($peak));
            $niceMax = collect([1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($v) => $v >= $peak);
            $W = 800; $H = 220; $n = count($daily);
            $x = fn ($i) => $n > 1 ? round($i / ($n - 1) * $W, 2) : 0;
            $y = fn ($v) => round($H - $v / $niceMax * $H, 2);
            $line = collect($daily)->map(fn ($d, $i) => ($i ? 'L' : 'M').$x($i).','.$y($d['users']))->implode(' ');
            $area = $line." L{$W},{$H} L0,{$H} Z";
            $labelEvery = max(1, (int) ceil($n / 6));
        @endphp

        @if ($error)
            <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">Certaines données n’ont pas pu être chargées : {{ $error }}</div>
        @endif

        {{-- Indicateurs --}}
        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-3 2xl:grid-cols-6">
            @foreach ($tiles as $tile)
                @php
                    $prev = $tile['kpi']['previous'];
                    $points = ! empty($tile['points']);
                    $delta = $points
                        ? ($tile['kpi']['value'] - $prev) * 100
                        : ($prev > 0 ? ($tile['kpi']['value'] - $prev) / $prev * 100 : null);
                @endphp
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <p class="text-sm text-gray-500">{{ $tile['label'] }}</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-gray-900">{{ $tile['display'] }}</p>
                    @if ($delta === null)
                        <p class="mt-1 text-xs text-gray-500">pas de comparaison</p>
                    @else
                        <p class="mt-1 flex items-center gap-1 text-xs">
                            <span @class(['inline-flex items-center gap-0.5 font-medium', 'text-emerald-700' => $delta >= 0, 'text-red-600' => $delta < 0])>
                                <svg class="h-3 w-3 {{ $delta < 0 ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-7 7l7-7 7 7"/></svg>
                                {{ ($delta >= 0 ? '+' : '−').number_format(abs($delta), $points ? 1 : 0, ',', ' ') }} {{ $points ? 'pts' : '%' }}
                            </span>
                            <span class="text-gray-500">vs {{ $days }} j précédents</span>
                        </p>
                    @endif
                    @if (! empty($tile['note']))
                        <p class="mt-2 border-t border-gray-100 pt-2 text-xs leading-snug text-gray-500">{{ $tile['note'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Utilisateurs par jour --}}
        <section class="mt-6 rounded-xl border border-gray-200 bg-white p-5">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-semibold text-gray-900">Utilisateurs par jour</h2>
                <span class="text-sm text-gray-500">{{ $days }} derniers jours</span>
            </div>

            <div class="mt-5 flex gap-3">
                <div class="relative w-10 shrink-0 text-end text-xs tabular-nums text-gray-500" style="height: {{ $H }}px" aria-hidden="true">
                    @foreach ([1, 0.5, 0] as $f)
                        <span class="absolute end-0 -translate-y-1/2" style="top: {{ (1 - $f) * 100 }}%">{{ $fmt($niceMax * $f) }}</span>
                    @endforeach
                </div>
                <div class="relative min-w-0 flex-1">
                    <div id="ga-chart" class="relative" style="height: {{ $H }}px">
                        <svg viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" role="img" aria-label="Courbe des utilisateurs par jour (tableau détaillé ci-dessous)">
                            @foreach ([0, 0.5, 1] as $f)
                                <line x1="0" x2="{{ $W }}" y1="{{ $H * $f }}" y2="{{ $H * $f }}" stroke="#E5E7EB" stroke-width="1" vector-effect="non-scaling-stroke" @if ($f < 1) stroke-dasharray="3 4" @endif />
                            @endforeach
                            <path d="{{ $area }}" fill="#FF1F8E" fill-opacity="0.08" />
                            <path d="{{ $line }}" fill="none" stroke="#E84800" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                        </svg>
                        <div id="ga-crosshair" class="pointer-events-none absolute inset-y-0 hidden w-px bg-gray-300"></div>
                        <div id="ga-dot" class="pointer-events-none absolute hidden h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-primary-700 shadow"></div>
                        <div id="ga-tooltip" class="pointer-events-none absolute top-0 z-10 hidden min-w-36 rounded-lg bg-gray-900 px-3 py-2 text-xs text-white shadow-lg"></div>
                    </div>
                    <div class="relative mt-2 h-4 text-xs text-gray-500" aria-hidden="true">
                        @foreach ($daily as $i => $d)
                            {{-- Dernier jour toujours affiché ; les étiquettes trop proches de lui sont omises. --}}
                            @if ($i === $n - 1 || ($i % $labelEvery === 0 && $n - 1 - $i >= $labelEvery * 0.7))
                                <span class="absolute whitespace-nowrap {{ $i === 0 ? '' : ($i === $n - 1 ? '-translate-x-full' : '-translate-x-1/2') }}" style="left: {{ $n > 1 ? $i / ($n - 1) * 100 : 0 }}%">{{ \Illuminate\Support\Carbon::parse($d['date'])->translatedFormat('d M') }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-gray-500 hover:text-gray-700">Voir les données en tableau</summary>
                <div class="mt-3 max-h-72 overflow-auto rounded-lg border border-gray-100">
                    <table class="min-w-full text-sm">
                        <thead class="sticky top-0 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr><th class="px-4 py-2 text-start font-medium">Jour</th><th class="px-4 py-2 text-end font-medium">Utilisateurs</th><th class="px-4 py-2 text-end font-medium">Sessions</th><th class="px-4 py-2 text-end font-medium">Pages vues</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 tabular-nums">
                            @foreach (array_reverse($daily) as $d)
                                <tr><td class="px-4 py-1.5 text-gray-600">{{ \Illuminate\Support\Carbon::parse($d['date'])->translatedFormat('D d M Y') }}</td><td class="px-4 py-1.5 text-end">{{ $d['users'] }}</td><td class="px-4 py-1.5 text-end">{{ $d['sessions'] }}</td><td class="px-4 py-1.5 text-end">{{ $d['views'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        {{-- Classements --}}
        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
            @include('admin.partials.ranking', [
                'title' => 'Pages les plus vues', 'unit' => 'vues', 'class' => 'xl:col-span-2',
                'rows' => collect($report['pages'])->map(fn ($r) => ['label' => $r['pagePath'], 'value' => (int) $r['screenPageViews'], 'mono' => true]),
            ])
            @include('admin.partials.ranking', [
                'title' => 'Sources de trafic', 'unit' => 'sessions',
                'rows' => collect($report['channels'])->map(fn ($r) => ['label' => $channelLabels[$r['sessionDefaultChannelGroup']] ?? $r['sessionDefaultChannelGroup'], 'value' => (int) $r['sessions']]),
            ])
            @include('admin.partials.ranking', [
                'title' => 'Pays', 'unit' => 'utilisateurs',
                'rows' => collect($report['countries'])->map(fn ($r) => ['label' => $r['country'] === '(not set)' ? 'Inconnu' : $r['country'], 'value' => (int) $r['activeUsers']]),
            ])
            @include('admin.partials.ranking', [
                'title' => 'Appareils', 'unit' => 'utilisateurs',
                'rows' => collect($report['devices'])->map(fn ($r) => ['label' => $deviceLabels[$r['deviceCategory']] ?? ucfirst($r['deviceCategory']), 'value' => (int) $r['activeUsers']]),
            ])
            @include('admin.partials.ranking', [
                'title' => 'Langues du navigateur', 'unit' => 'utilisateurs',
                'rows' => collect($report['languages'])->map(fn ($r) => ['label' => $r['language'], 'value' => (int) $r['activeUsers']]),
            ])
        </div>

        <p class="mt-6 text-xs text-gray-500">Source : Google Analytics 4. Seuls les visiteurs ayant accepté la mesure d’audience sont comptabilisés.</p>

        @push('scripts')
            <script @nonce>
                // Infobulle + réticule sur la courbe des utilisateurs.
                (() => {
                    const data = @js(collect($daily)->map(fn ($d) => [
                        'label' => \Illuminate\Support\Carbon::parse($d['date'])->translatedFormat('l d F'),
                        'users' => $d['users'], 'sessions' => $d['sessions'], 'views' => $d['views'],
                    ])->values());
                    const max = @js($niceMax);
                    const chart = document.getElementById('ga-chart');
                    const cross = document.getElementById('ga-crosshair');
                    const dot = document.getElementById('ga-dot');
                    const tip = document.getElementById('ga-tooltip');
                    const nf = new Intl.NumberFormat('fr-FR');

                    const hide = () => [cross, dot, tip].forEach((el) => el.classList.add('hidden'));
                    chart.addEventListener('mouseleave', hide);
                    chart.addEventListener('mousemove', (e) => {
                        const rect = chart.getBoundingClientRect();
                        const ratio = Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width));
                        const i = Math.round(ratio * (data.length - 1));
                        const d = data[i];
                        const px = data.length > 1 ? i / (data.length - 1) * rect.width : 0;
                        const py = rect.height - d.users / max * rect.height;

                        cross.style.left = px + 'px';
                        dot.style.left = px + 'px';
                        dot.style.top = py + 'px';
                        tip.innerHTML = `<p class="font-medium first-letter:uppercase">${d.label}</p>`
                            + `<p class="mt-1 flex justify-between gap-4"><span class="text-gray-300">Utilisateurs</span><span class="tabular-nums font-semibold">${nf.format(d.users)}</span></p>`
                            + `<p class="flex justify-between gap-4"><span class="text-gray-300">Sessions</span><span class="tabular-nums">${nf.format(d.sessions)}</span></p>`
                            + `<p class="flex justify-between gap-4"><span class="text-gray-300">Pages vues</span><span class="tabular-nums">${nf.format(d.views)}</span></p>`;
                        [cross, dot, tip].forEach((el) => el.classList.remove('hidden'));
                        // Bascule l'infobulle à gauche du réticule près du bord droit.
                        const left = px + 12 + tip.offsetWidth > rect.width ? px - 12 - tip.offsetWidth : px + 12;
                        tip.style.left = Math.max(0, left) + 'px';
                    });
                })();
            </script>
        @endpush
    @endif
@endsection
