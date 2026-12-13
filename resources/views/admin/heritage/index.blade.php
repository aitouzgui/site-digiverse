@extends('admin.layout')

@section('title', 'Anciens Bâtonniers')

@php
    $input = 'rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
    $btn = 'inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50';
    $filtered = $search !== '' || $status !== '';
@endphp

@section('content')
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <p class="min-w-0 text-sm text-gray-500">
            Galerie historique du Barreau (« Mémoire du Barreau ») : une fiche par mandat, dans l’ordre de la présentation.
        </p>
        <div class="flex flex-wrap items-center gap-2 xl:shrink-0">
            @if ($total > 1)
                <form method="POST" action="{{ route('admin.heritage.sort') }}" data-confirm="Remettre toute la galerie dans l’ordre des mandats ? L’ordre réglé à la main sera perdu.">
                    @csrf
                    <button type="submit" class="{{ $btn }}">Trier par mandat</button>
                </form>
            @endif
            <a href="{{ route('admin.heritage.settings') }}" class="{{ $btn }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v11H4zM8 20h8M12 16v4"/></svg>
                Réglages de la présentation
            </a>
            <a href="{{ route('admin.heritage.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m8-8H4"/></svg>
                Nouveau Bâtonnier
            </a>
        </div>
    </div>

    {{-- Synthèse --}}
    <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white px-5 py-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Mandats</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $total }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white px-5 py-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Dans la présentation</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $activeCount }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white px-5 py-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Période · durée</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">
                {{ $span ? ($span[0] === $span[1] ? $span[0] : $span[0].' – '.$span[1]) : '—' }}
                <span class="text-sm font-medium text-gray-500">· {{ $seconds }} s / portrait</span>
            </p>
        </div>
    </div>

    {{-- Filtres --}}
    <form method="GET" class="mt-5 flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Rechercher un nom, une année…" class="{{ $input }} w-64">
        <select name="statut" class="{{ $input }}" data-autosubmit>
            <option value="">Toutes les fiches</option>
            <option value="actif" @selected($status === 'actif')>Dans la présentation</option>
            <option value="inactif" @selected($status === 'inactif')>Retirées</option>
        </select>
        <button type="submit" class="{{ $btn }}">Filtrer</button>
        @if ($filtered)
            <a href="{{ route('admin.heritage.index') }}" class="text-sm text-gray-500 hover:text-gray-900">Effacer</a>
        @endif
    </form>

    <div class="mt-4 overflow-hidden rounded-xl border border-gray-200 bg-white">
        @if ($presidents->isEmpty())
            <div class="px-6 py-12 text-center text-sm text-gray-500">
                @if ($filtered)
                    Aucune fiche ne correspond à ces filtres.
                @else
                    La galerie est vide.
                    <a href="{{ route('admin.heritage.create') }}" class="font-semibold text-primary-700 hover:underline">Ajouter le premier Bâtonnier</a>
                @endif
            </div>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($presidents as $president)
                    @php $rank = $positions[$president->id]; @endphp
                    <li @class(['flex items-center gap-4 px-4 py-3 sm:px-5', 'opacity-60' => ! $president->is_active])>
                        <span class="w-7 shrink-0 text-end text-sm font-semibold tabular-nums text-gray-400">{{ $rank + 1 }}</span>
                        @if ($thumb = $president->thumbUrl())
                            <img src="{{ $thumb }}" alt="" class="h-14 w-11 shrink-0 rounded-md object-cover ring-1 ring-gray-200">
                        @else
                            <span class="flex h-14 w-11 shrink-0 items-center justify-center rounded-md bg-gray-100 text-sm font-bold text-gray-400">{{ $president->initials() }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-gray-900">
                                {{ $president->name_fr }}
                                @if ($president->name_ar)
                                    <span class="ms-2 font-medium text-gray-500" dir="rtl">{{ $president->name_ar }}</span>
                                @endif
                            </p>
                            <p class="text-sm tabular-nums text-gray-500">
                                {{ $president->termLabel() }}
                                @unless ($president->is_active)
                                    <span class="ms-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Retiré de la présentation</span>
                                @endunless
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @unless ($filtered)
                                @foreach (['up' => ['M5 15l7-7 7 7', 'Monter', $rank === 0], 'down' => ['M19 9l-7 7-7-7', 'Descendre', $rank === $total - 1]] as $dir => [$icon, $label, $disabled])
                                    <form method="POST" action="{{ route('admin.heritage.move', $president) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="{{ $dir }}">
                                        <button type="submit" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 disabled:opacity-30" title="{{ $label }}" aria-label="{{ $label }}" @disabled($disabled)>
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                                        </button>
                                    </form>
                                @endforeach
                            @endunless
                            <form method="POST" action="{{ route('admin.heritage.toggle', $president) }}">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100">
                                    {{ $president->is_active ? 'Retirer' : 'Réactiver' }}
                                </button>
                            </form>
                            <a href="{{ route('admin.heritage.edit', $president) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium text-primary-700 hover:bg-primary-50">Modifier</a>
                            <form method="POST" action="{{ route('admin.heritage.destroy', $president) }}" data-confirm="Supprimer définitivement la fiche de « {{ $president->name_fr }} » et sa photographie ?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50">Supprimer</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    @if ($filtered && $presidents->isNotEmpty())
        <p class="mt-2 text-xs text-gray-500">Effacez les filtres pour changer l’ordre de la galerie.</p>
    @endif
@endsection
