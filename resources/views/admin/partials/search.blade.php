{{-- Champ de recherche GET qui conserve les autres filtres ($keep : noms de paramètres). --}}
<form method="GET" class="relative w-full sm:w-72" role="search">
    @foreach ($keep ?? [] as $param)
        @if (request()->filled($param))
            <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
        @endif
    @endforeach
    <svg class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" aria-label="Rechercher"
           class="w-full rounded-lg border border-gray-200 bg-white py-2 pe-3 ps-9 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
</form>
