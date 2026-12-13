@extends('admin.layout')

@section('title', 'Réglages de la présentation')

@use('App\Support\HeritageShow')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $label = 'mb-1.5 block text-sm font-medium text-gray-700';
        $texts = [
            ['intro_title', 'Titre d’ouverture', 'عنوان الافتتاح', 120, false],
            ['intro_text',  'Texte d’ouverture', 'نص الافتتاح', 300, true],
            ['outro_text',  'Texte de clôture',  'نص الختام', 300, true],
        ];
    @endphp

    <a href="{{ route('admin.heritage.index') }}" class="text-sm text-gray-500 hover:text-gray-900">← Anciens Bâtonniers</a>

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.heritage.settings.update') }}" class="mt-4 grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 xl:col-span-2">
            <div>
                <h2 class="font-semibold text-gray-900">Textes</h2>
                <p class="mt-1 text-sm text-gray-500">Affichés à l’ouverture et à la clôture de la présentation. Vide : le texte par défaut (en gris) est utilisé, traduit.</p>
            </div>
            @foreach ($texts as [$key, $fr, $ar, $max, $long])
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach (['fr' => $fr, 'ar' => $ar] as $lang => $text)
                        @php $name = "{$key}_{$lang}"; @endphp
                        <div>
                            <label for="{{ $name }}" class="{{ $label }}">{{ $text }} <span class="font-normal text-gray-500">({{ $max }} car.)</span></label>
                            @if ($long)
                                <textarea id="{{ $name }}" name="{{ $name }}" rows="3" maxlength="{{ $max }}" @if ($lang === 'ar') dir="rtl" @endif
                                          placeholder="{{ HeritageShow::defaultText($key, $lang) }}" class="{{ $input }}">{{ old($name, $values[$name]) }}</textarea>
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $values[$name]) }}" maxlength="{{ $max }}" @if ($lang === 'ar') dir="rtl" @endif
                                       placeholder="{{ HeritageShow::defaultText($key, $lang) }}" class="{{ $input }}">
                            @endif
                            @error($name) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="space-y-5">
            <div class="space-y-5 rounded-xl border border-gray-200 bg-white p-6">
                <h2 class="font-semibold text-gray-900">Déroulé</h2>
                <div>
                    <label for="seconds" class="{{ $label }}">Durée par portrait (secondes)</label>
                    <input id="seconds" name="seconds" type="number" min="{{ HeritageShow::SECONDS_MIN }}" max="{{ HeritageShow::SECONDS_MAX }}" value="{{ old('seconds', $values['seconds']) }}" required class="{{ $input }} tabular-nums">
                    <p class="mt-1 text-xs text-gray-500">Entre {{ HeritageShow::SECONDS_MIN }} et {{ HeritageShow::SECONDS_MAX }} s ({{ HeritageShow::SECONDS_DEFAULT }} par défaut).</p>
                    @error('seconds') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <fieldset>
                    <legend class="{{ $label }}">Style des portraits</legend>
                    <div class="space-y-2">
                        @foreach (HeritageShow::STYLES as $value => $text)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="radio" name="style" value="{{ $value }}" class="border-gray-300" @checked(old('style', $values['style']) === $value)>
                                {{ $text }}
                            </label>
                        @endforeach
                    </div>
                    @error('style') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </fieldset>
                <label class="flex items-start gap-3 text-sm">
                    <input type="hidden" name="show_number" value="0">
                    <input type="checkbox" name="show_number" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('show_number', $values['show_number']))>
                    <span>
                        <span class="font-medium text-gray-900">Afficher le numéro d’ordre</span>
                        <span class="block text-xs text-gray-500">« N° 12 » sur la carte de chaque portrait : son rang dans la galerie.</span>
                    </span>
                </label>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6">
                <h2 class="font-semibold text-gray-900">Bande-son <span class="text-sm font-normal text-gray-500">(facultative)</span></h2>
                @if ($soundtrackUrl)
                    <audio controls preload="none" src="{{ $soundtrackUrl }}" class="mt-3 w-full"></audio>
                    <label class="mt-2 flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="remove_soundtrack" value="1" class="rounded border-gray-300"> Retirer la bande-son</label>
                @endif
                <input type="file" name="soundtrack" accept="audio/mpeg,audio/ogg,audio/mp4,.mp3,.ogg,.m4a" class="mt-3 block w-full text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
                <p class="mt-2 text-xs text-gray-500">MP3, OGG ou M4A, 12 Mo max. {{ $soundtrackUrl ? 'Un nouveau fichier remplace l’actuel.' : '' }}</p>
                @error('soundtrack') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="w-full rounded-lg bg-primary-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer les réglages</button>
        </div>
    </form>
@endsection
