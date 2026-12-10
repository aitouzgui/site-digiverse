@extends('admin.layout')

@section('title', 'Tableau de bord')

@section('content')
    @php
        $cards = [
            ['label' => 'Demandes de démo', 'value' => $stats['demos_total'], 'hint' => $stats['demos_week'].' cette semaine', 'href' => route('admin.demo-requests.index')],
            ['label' => 'À traiter', 'value' => $stats['demos_new'], 'hint' => 'demandes au statut « Nouveau »', 'href' => route('admin.demo-requests.index', ['status' => 'new'])],
            ['label' => 'Messages non lus', 'value' => $stats['messages_unread'], 'hint' => 'formulaire de contact', 'href' => route('admin.contact-messages.index', ['box' => 'unread'])],
            ['label' => 'Taux de conversion', 'value' => $stats['conversion'] === null ? '—' : $stats['conversion'].' %', 'hint' => 'gagnées / clôturées', 'href' => route('admin.demo-requests.index', ['status' => 'won'])],
        ];
        $max = max(1, $chart->max('total'));
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            <a href="{{ $card['href'] }}" class="rounded-xl border border-gray-200 bg-white p-5 transition hover:border-primary-200 hover:shadow-sm">
                <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900">{{ $card['value'] }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $card['hint'] }}</p>
            </a>
        @endforeach
    </div>

    {{-- Élections : état de la rubrique sur l'accueil et ce qui reste à faire. --}}
    @if ($election)
        @php
            $modes = [
                'candidates' => ['Présentation des candidats en ligne', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
                'pending'    => ['Dépouillement annoncé sur l’accueil', 'bg-amber-50 text-amber-800 ring-amber-200'],
                'results'    => ['Résultats en ligne', 'bg-primary-50 text-primary-800 ring-primary-200'],
                'off'        => ['Rubrique désactivée', 'bg-gray-100 text-gray-600 ring-gray-200'],
                null         => ['Rien d’affiché sur l’accueil', 'bg-gray-100 text-gray-600 ring-gray-200'],
            ];
            [$modeLabel, $modeClass] = $modes[$election['mode']] ?? $modes[null];
        @endphp
        <section class="mt-6 rounded-xl border border-gray-200 bg-white p-5" aria-labelledby="election-title">
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="election-title" class="font-semibold text-gray-900">Élections · {{ $election['label'] }}</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $modeClass }}">{{ $modeLabel }}</span>
                @if ($election['date'])<span class="text-sm text-gray-500">Scrutin le {{ $election['date']->format('d/m/Y') }}</span>@endif
                <span class="ms-auto flex gap-2 text-sm">
                    <a href="{{ route('admin.candidates.index') }}" class="rounded-lg border border-gray-200 px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-50">Candidats</a>
                    <a href="{{ route('admin.candidates.results') }}" class="rounded-lg bg-primary-700 px-3 py-1.5 font-semibold text-white hover:bg-primary-800">Résultats</a>
                </span>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                <div><dt class="text-gray-500">Candidats publiés</dt><dd class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $election['published'] }}</dd>
                    @if ($election['hidden'])<dd class="text-xs text-gray-500">+ {{ $election['hidden'] }} masqué{{ $election['hidden'] > 1 ? 's' : '' }}</dd>@endif</div>
                <div><dt class="text-gray-500">Voix à saisir</dt><dd @class(['mt-1 text-2xl font-bold tabular-nums', 'text-amber-700' => $election['missing'], 'text-emerald-700' => ! $election['missing']])>{{ $election['missing'] }}</dd>
                    <dd class="text-xs text-gray-500">{{ $election['missing'] ? 'candidat'.($election['missing'] > 1 ? 's' : '').' sans voix' : 'toutes saisies' }}</dd></div>
                <div><dt class="text-gray-500">Élus cochés</dt><dd class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $election['elected'] }}@if ($election['seats'])<span class="text-base font-medium text-gray-500"> / {{ $election['seats'] }}</span>@endif</dd>
                    <dd class="text-xs text-gray-500">{{ $election['seats'] ? 'sièges à pourvoir' : 'sièges non précisés' }}</dd></div>
                <div><dt class="text-gray-500">À vérifier</dt><dd @class(['mt-1 text-2xl font-bold tabular-nums', 'text-amber-700' => $election['warnings'], 'text-emerald-700' => ! $election['warnings']])>{{ $election['warnings'] }}</dd>
                    <dd class="text-xs text-gray-500">{{ $election['warnings'] ? 'écart élus / sièges' : 'aucun écart' }}</dd></div>
            </dl>
        </section>
    @endif

    {{-- Relances du jour et en retard --}}
    @if ($followUps->isNotEmpty())
        <section class="mt-6 rounded-xl border border-amber-200 bg-white">
            <div class="flex items-center justify-between border-b border-amber-100 bg-amber-50/60 px-5 py-3">
                <h2 class="flex items-center gap-2 font-semibold text-gray-900">
                    <svg class="h-5 w-5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    À relancer aujourd’hui
                </h2>
                <a href="{{ route('admin.demo-requests.index', ['status' => 'follow_up']) }}" class="text-sm font-medium text-primary-700 hover:text-primary-800">Tout voir</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @foreach ($followUps as $demo)
                    <li>
                        <a href="{{ route('admin.demo-requests.show', $demo) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50">
                            <span @class([
                                'w-28 shrink-0 text-sm tabular-nums',
                                'font-semibold text-red-600' => $demo->followUpOverdue(),
                                'font-medium text-amber-700' => ! $demo->followUpOverdue(),
                            ])>
                                {{ $demo->followUpOverdue() ? 'Retard · '.$demo->next_action_at->format('d/m') : $demo->next_action_at->format('H:i') }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-900">{{ $demo->company }} <span class="font-normal text-gray-500">· {{ $demo->name }}</span></p>
                                <p class="truncate text-xs text-gray-500">{{ $demo->next_action ?: 'Relance prévue' }}</p>
                            </div>
                            @include('admin.partials.status-badge', ['demo' => $demo])
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Demandes par jour --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 xl:col-span-2">
            <div class="flex items-baseline justify-between">
                <h2 class="font-semibold text-gray-900">Demandes de démo — 30 derniers jours</h2>
                <span class="text-sm tabular-nums text-gray-500">{{ $chart->sum('total') }} au total</span>
            </div>
            <div class="mt-6 flex h-44 items-end gap-1" role="img" aria-label="Histogramme des demandes de démo par jour">
                @foreach ($chart as $day)
                    <div class="group relative flex h-full flex-1 items-end">
                        <div class="w-full rounded-t {{ $day['total'] ? 'bg-primary-400 group-hover:bg-primary-700' : 'bg-gray-100' }}"
                             style="height: {{ $day['total'] ? max(4, $day['total'] / $max * 100) : 2 }}%"></div>
                        <div class="pointer-events-none absolute bottom-full left-1/2 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded bg-gray-900 px-2 py-1 text-xs text-white group-hover:block">
                            {{ $day['date']->translatedFormat('d M') }} : {{ $day['total'] }}
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-xs text-gray-500">
                <span>{{ $chart->first()['date']->translatedFormat('d M') }}</span>
                <span>Aujourd’hui</span>
            </div>
        </section>

        {{-- Pipeline --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="font-semibold text-gray-900">Pipeline</h2>
            <ul class="mt-4 space-y-3">
                @foreach (\App\Models\DemoRequest::STATUSES as $code => $status)
                    @php $count = $byStatus[$code] ?? 0; @endphp
                    <li>
                        <a href="{{ route('admin.demo-requests.index', ['status' => $code]) }}" class="block">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">{{ $status['label'] }}</span>
                                <span class="font-medium tabular-nums text-gray-900">{{ $count }}</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-gray-100">
                                <div class="h-full rounded-full bg-primary-400" style="width: {{ $stats['demos_total'] ? $count / $stats['demos_total'] * 100 : 0 }}%"></div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="font-semibold text-gray-900">Dernières demandes de démo</h2>
                <a href="{{ route('admin.demo-requests.index') }}" class="text-sm font-medium text-primary-700 hover:text-primary-800">Tout voir</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($latestDemos as $demo)
                    <li>
                        <a href="{{ route('admin.demo-requests.show', $demo) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-900">{{ $demo->company }}</p>
                                <p class="truncate text-xs text-gray-500">{{ $demo->name }} · {{ $demo->created_at->diffForHumans() }}</p>
                            </div>
                            @include('admin.partials.status-badge', ['demo' => $demo])
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-gray-500">Aucune demande pour le moment.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="font-semibold text-gray-900">Derniers messages</h2>
                <a href="{{ route('admin.contact-messages.index') }}" class="text-sm font-medium text-primary-700 hover:text-primary-800">Tout voir</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($latestMessages as $message)
                    <li>
                        <a href="{{ route('admin.contact-messages.show', $message) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $message->isRead() ? 'bg-transparent' : 'bg-primary-700' }}" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm {{ $message->isRead() ? 'text-gray-700' : 'font-semibold text-gray-900' }}">{{ $message->subject }}</p>
                                <p class="truncate text-xs text-gray-500">{{ $message->name }} · {{ $message->created_at->diffForHumans() }}</p>
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-gray-500">Aucun message pour le moment.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
