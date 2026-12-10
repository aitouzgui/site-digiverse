@extends('admin.layout')

@section('title', 'Demandes de démo')

@section('content')
    @php
        $current = request('status');
        $tabs = ['' => ['label' => 'Toutes', 'count' => $counts->sum()], 'follow_up' => ['label' => 'À relancer', 'count' => $followUpCount, 'alert' => true]]
            + collect(\App\Models\DemoRequest::STATUSES)->map(fn ($s, $code) => ['label' => $s['label'], 'count' => $counts[$code] ?? 0])->all();
    @endphp

    <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
        <nav class="-mx-1 flex gap-1 overflow-x-auto pb-1" aria-label="Filtrer par statut">
            @foreach ($tabs as $code => $tab)
                @php $active = (string) $current === (string) $code; @endphp
                <a href="{{ route('admin.demo-requests.index', array_filter(['status' => $code, 'q' => request('q')])) }}"
                   @class([
                       'whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium transition',
                       'bg-gray-900 text-white' => $active,
                       'text-gray-600 hover:bg-white hover:text-gray-900' => ! $active,
                   ])>
                    {{ $tab['label'] }}
                    @if (! empty($tab['alert']) && $tab['count'] > 0 && ! $active)
                        <span class="ms-1 rounded-full bg-red-500 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-white">{{ $tab['count'] }}</span>
                    @else
                        <span class="ms-1 tabular-nums {{ $active ? 'text-gray-300' : 'text-gray-500' }}">{{ $tab['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="flex gap-2">
            @include('admin.partials.search', ['placeholder' => 'Nom, email, entreprise…', 'keep' => ['status']])
            <a href="{{ route('admin.demo-requests.export', request()->only('q', 'status')) }}"
               class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                CSV
            </a>
        </div>
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-start text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-start font-medium">Entreprise</th>
                        <th class="hidden px-5 py-3 text-start font-medium sm:table-cell">Contact</th>
                        <th class="hidden px-5 py-3 text-start font-medium md:table-cell">Produit</th>
                        <th class="px-5 py-3 text-start font-medium">Statut</th>
                        <th class="hidden px-5 py-3 text-start font-medium lg:table-cell">Relance</th>
                        <th class="hidden px-5 py-3 text-start font-medium sm:table-cell">Reçue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($demoRequests as $demo)
                        <tr class="relative hover:bg-gray-50">
                            <td class="px-5 py-3">
                                <a href="{{ route('admin.demo-requests.show', $demo) }}" class="font-medium text-gray-900 after:absolute after:inset-0">{{ $demo->company }}</a>
                                <p class="text-xs text-gray-500 sm:hidden">{{ $demo->name }}</p>
                            </td>
                            <td class="hidden px-5 py-3 sm:table-cell">
                                <p class="text-gray-900">{{ $demo->name }}</p>
                                <p class="text-xs text-gray-500">{{ $demo->email }}</p>
                            </td>
                            <td class="hidden px-5 py-3 text-gray-600 md:table-cell">{{ $demo->productLabel() ?: '—' }}</td>
                            <td class="px-5 py-3">@include('admin.partials.status-badge', ['demo' => $demo])</td>
                            <td class="hidden whitespace-nowrap px-5 py-3 lg:table-cell">
                                @if ($demo->next_action_at)
                                    <span @class([
                                        'inline-flex items-center gap-1',
                                        'font-medium text-red-600' => $demo->followUpOverdue(),
                                        'font-medium text-amber-700' => ! $demo->followUpOverdue() && $demo->next_action_at->isToday(),
                                        'text-gray-600' => ! $demo->followUpOverdue() && ! $demo->next_action_at->isToday(),
                                    ]) title="{{ $demo->next_action }}">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        @if ($demo->followUpOverdue()) En retard · @elseif ($demo->next_action_at->isToday()) Aujourd’hui · @endif
                                        {{ $demo->next_action_at->format('d/m H:i') }}
                                    </span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-3 text-gray-500 sm:table-cell" title="{{ $demo->created_at->format('d/m/Y H:i') }}">{{ $demo->created_at->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-gray-500">Aucune demande ne correspond à ces critères.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $demoRequests->links() }}</div>
@endsection
