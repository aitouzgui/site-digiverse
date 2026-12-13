@extends('admin.layout')

@section('title', $president->exists ? 'Modifier un ancien Bâtonnier' : 'Nouveau Bâtonnier')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $label = 'mb-1.5 block text-sm font-medium text-gray-700';
    @endphp

    <a href="{{ route('admin.heritage.index') }}" class="text-sm text-gray-500 hover:text-gray-900">← Anciens Bâtonniers</a>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $president->exists ? route('admin.heritage.update', $president) : route('admin.heritage.store') }}"
          class="mt-4 grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @if ($president->exists) @method('PUT') @endif

        <div class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 xl:col-span-2">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name_fr" class="{{ $label }}">Nom en français</label>
                    <input id="name_fr" name="name_fr" value="{{ old('name_fr', $president->name_fr) }}" required maxlength="150" class="{{ $input }} font-semibold" placeholder="Maître …">
                    @error('name_fr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="name_ar" class="{{ $label }}">الاسم بالعربية <span class="font-normal text-gray-500">(facultatif)</span></label>
                    <input id="name_ar" name="name_ar" value="{{ old('name_ar', $president->name_ar) }}" maxlength="150" dir="rtl" class="{{ $input }} font-semibold">
                    @error('name_ar') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="term_start" class="{{ $label }}">Début du mandat</label>
                    <input id="term_start" name="term_start" type="number" min="1900" max="{{ now()->year + 1 }}" value="{{ old('term_start', $president->term_start) }}" required class="{{ $input }} tabular-nums" placeholder="{{ now()->year }}">
                    @error('term_start') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="term_end" class="{{ $label }}">Fin du mandat <span class="font-normal text-gray-500">(facultatif)</span></label>
                    <input id="term_end" name="term_end" type="number" min="1900" max="{{ now()->year + 1 }}" value="{{ old('term_end', $president->term_end) }}" class="{{ $input }} tabular-nums">
                    <p class="mt-1 text-xs text-gray-500">Vide : fin inconnue (affiché « {{ old('term_start', $president->term_start) ?: 'AAAA' }} – ? »).</p>
                    @error('term_end') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="biography_fr" class="{{ $label }}">Biographie en français <span class="font-normal text-gray-500">(facultatif, 1200 car.)</span></label>
                    <textarea id="biography_fr" name="biography_fr" rows="6" maxlength="1200" class="{{ $input }}">{{ old('biography_fr', $president->biography_fr) }}</textarea>
                    @error('biography_fr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="biography_ar" class="{{ $label }}">السيرة بالعربية <span class="font-normal text-gray-500">(facultatif)</span></label>
                    <textarea id="biography_ar" name="biography_ar" rows="6" maxlength="1200" dir="rtl" class="{{ $input }}">{{ old('biography_ar', $president->biography_ar) }}</textarea>
                    @error('biography_ar') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="-mt-2 text-xs text-gray-500">Chaque langue retombe sur l’autre quand elle est vide.</p>
        </div>

        <div class="space-y-5">
            <div class="rounded-xl border border-gray-200 bg-white p-6">
                <span class="{{ $label }}">Photographie</span>
                <div class="flex items-start gap-4">
                    @if ($president->exists && $president->thumbUrl())
                        <img src="{{ $president->thumbUrl() }}" alt="" class="h-28 w-22 rounded-lg object-cover ring-1 ring-gray-200">
                    @else
                        <span class="flex h-28 w-22 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-lg font-bold text-gray-400">{{ $president->exists ? $president->initials() : '?' }}</span>
                    @endif
                    <div class="min-w-0 space-y-2 text-sm">
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
                        @if ($president->photo)
                            <label class="flex items-center gap-2 text-gray-600"><input type="checkbox" name="remove_photo" value="1" class="rounded border-gray-300"> Retirer la photographie</label>
                        @endif
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-500">Portrait officiel, JPG, PNG ou WebP, 12 Mo max. Il est ramené à 1800 px et réencodé en JPEG ; sans photo, les initiales sont affichées.</p>
                @error('photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6">
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="is_active" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('is_active', $president->is_active))>
                    <span>
                        <span class="font-medium text-gray-900">Dans la présentation</span>
                        <span class="block text-xs text-gray-500">Décochée, la fiche est conservée mais n’est plus projetée.</span>
                    </span>
                </label>
                @unless ($president->exists)
                    <p class="mt-3 text-xs text-gray-500">La fiche prend sa place dans l’ordre des mandats ; vous pourrez la déplacer ensuite.</p>
                @endunless
            </div>

            <button type="submit" class="w-full rounded-lg bg-primary-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-800">
                {{ $president->exists ? 'Enregistrer' : 'Ajouter à la galerie' }}
            </button>
        </div>
    </form>
@endsection
