@extends('admin.layout')

@section('title', 'Catégories du Conseil')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $label = 'mb-1 block text-xs font-medium text-gray-600';
    @endphp

    <a href="{{ route('admin.candidates.index', ['category' => 'conseil']) }}" class="text-sm text-gray-500 hover:text-gray-900">← Candidats</a>
    <p class="mt-3 max-w-3xl text-sm text-gray-500">
        Le Conseil de l’Ordre est élu par catégories : chaque catégorie a ses candidats (liste générale et liste des femmes)
        et son nombre d’élus. Sur l’accueil, chaque catégorie a son onglet, dans l’ordre ci-dessous.
    </p>

    @error('delete')
        <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-inset ring-red-200" role="alert">{{ $message }}</p>
    @enderror
    @if ($uncategorized)
        <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
            {{ $uncategorized }} candidat{{ $uncategorized > 1 ? 's' : '' }} du Conseil {{ $uncategorized > 1 ? 'n’ont' : 'n’a' }} pas de catégorie :
            {{ $uncategorized > 1 ? 'ils sont présentés' : 'il est présenté' }} à part sur l’accueil. Ouvrez leur fiche pour leur en attribuer une.
        </p>
    @endif

    <div class="mt-6 space-y-3">
        @forelse ($categories as $category)
            @php $bag = $errors->getBag('cat'.$category->id); @endphp
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <form method="POST" action="{{ route('admin.council-categories.update', $category) }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[4rem_1fr_1fr_7rem_7rem_auto] lg:items-end">
                    @csrf @method('PUT')
                    <div>
                        <label for="pos-{{ $category->id }}" class="{{ $label }}">Ordre</label>
                        <input id="pos-{{ $category->id }}" name="position" type="number" min="0" max="999" value="{{ $category->position }}" class="{{ $input }} tabular-nums">
                    </div>
                    <div>
                        <label for="fr-{{ $category->id }}" class="{{ $label }}">Nom</label>
                        <input id="fr-{{ $category->id }}" name="name_fr" value="{{ $category->name_fr }}" required maxlength="120" class="{{ $input }} font-semibold">
                    </div>
                    <div>
                        <label for="ar-{{ $category->id }}" class="{{ $label }}">الاسم بالعربية</label>
                        <input id="ar-{{ $category->id }}" name="name_ar" value="{{ $category->name_ar }}" maxlength="120" dir="rtl" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="seats-{{ $category->id }}" class="{{ $label }}">Nombre d’élus</label>
                        <input id="seats-{{ $category->id }}" name="seats" type="number" min="1" max="999" value="{{ $category->seats }}" class="{{ $input }} tabular-nums">
                    </div>
                    <div>
                        <label for="women-{{ $category->id }}" class="{{ $label }}">dont femmes</label>
                        <input id="women-{{ $category->id }}" name="women_seats" type="number" min="0" max="999" value="{{ $category->women_seats }}" class="{{ $input }} tabular-nums">
                    </div>
                    <button type="submit" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Enregistrer</button>
                </form>
                @foreach ($bag->all() as $message)<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@endforeach

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-gray-100 pt-3 text-sm">
                    <a href="{{ route('admin.candidates.index', ['category' => 'conseil', 'council_category' => $category->id]) }}" class="text-gray-600 hover:text-gray-900">
                        {{ $category->candidates_count }} candidat{{ $category->candidates_count > 1 ? 's' : '' }}
                        <span class="text-gray-400">· {{ $category->published_count }} publié{{ $category->published_count > 1 ? 's' : '' }}</span>
                    </a>
                    <a href="{{ route('admin.candidates.create', ['category' => 'conseil', 'council_category' => $category->id]) }}" class="font-medium text-primary-700 hover:underline">+ Ajouter un candidat</a>
                    <form method="POST" action="{{ route('admin.council-categories.destroy', $category) }}" class="ms-auto"
                          data-confirm="Supprimer la catégorie « {{ $category->name_fr }} » ?">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700 disabled:cursor-not-allowed disabled:text-gray-400"
                                @disabled($category->candidates_count) @if ($category->candidates_count) title="Supprimez ou déplacez d’abord ses candidats" @endif>Supprimer</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-gray-300 bg-white px-5 py-10 text-center text-sm text-gray-500">
                Aucune catégorie pour le moment. Ajoutez la première ci-dessous, puis ses candidats.
            </p>
        @endforelse
    </div>

    {{-- Nouvelle catégorie --}}
    @php $bag = $errors->getBag('new'); @endphp
    <form method="POST" action="{{ route('admin.council-categories.store') }}" class="mt-6 rounded-xl border border-gray-200 bg-white p-5">
        @csrf
        <h2 class="font-semibold text-gray-900">Nouvelle catégorie</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_7rem_7rem_auto] lg:items-end">
            <div>
                <label for="new-fr" class="{{ $label }}">Nom</label>
                <input id="new-fr" name="name_fr" value="{{ $bag->any() ? old('name_fr') : '' }}" required maxlength="120" placeholder="ex. Catégorie {{ $categories->count() + 1 }}" class="{{ $input }} font-semibold">
            </div>
            <div>
                <label for="new-ar" class="{{ $label }}">الاسم بالعربية</label>
                <input id="new-ar" name="name_ar" value="{{ $bag->any() ? old('name_ar') : '' }}" maxlength="120" dir="rtl" placeholder="مثال: الفئة {{ $categories->count() + 1 }}" class="{{ $input }}">
            </div>
            <div>
                <label for="new-seats" class="{{ $label }}">Nombre d’élus</label>
                <input id="new-seats" name="seats" type="number" min="1" max="999" value="{{ $bag->any() ? old('seats') : '' }}" class="{{ $input }} tabular-nums">
            </div>
            <div>
                <label for="new-women" class="{{ $label }}">dont femmes</label>
                <input id="new-women" name="women_seats" type="number" min="0" max="999" value="{{ $bag->any() ? old('women_seats') : '' }}" class="{{ $input }} tabular-nums">
            </div>
            <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Ajouter</button>
        </div>
        @foreach ($bag->all() as $message)<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@endforeach
        <p class="mt-3 text-xs text-gray-500">Nombre d’élus facultatif : affiché sous le nom de la catégorie sur l’accueil (« Nombre d’élus : 9 · dont 3 réservés aux femmes »).</p>
    </form>
@endsection
