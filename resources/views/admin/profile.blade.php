@extends('admin.layout')

@section('title', 'Mon profil')

@section('content')
    @php $user = auth()->user(); @endphp

    <form method="POST" action="{{ route('admin.profile.update') }}" class="max-w-xl space-y-6 rounded-xl border border-gray-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <h2 class="font-semibold text-gray-900">Informations</h2>
            @foreach ([['name', 'Nom', 'text', 'name'], ['email', 'Email', 'email', 'email']] as [$field, $label, $type, $autocomplete])
                <div>
                    <label for="{{ $field }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required value="{{ old($field, $user->$field) }}"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                    @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>

        <div class="space-y-4 border-t border-gray-100 pt-6">
            <div>
                <h2 class="font-semibold text-gray-900">Mot de passe</h2>
                <p class="text-sm text-gray-500">Laissez vide pour conserver le mot de passe actuel.</p>
            </div>
            @foreach ([
                ['current_password', 'Mot de passe actuel', 'current-password'],
                ['password', 'Nouveau mot de passe', 'new-password'],
                ['password_confirmation', 'Confirmation', 'new-password'],
            ] as [$field, $label, $autocomplete])
                <div>
                    <label for="{{ $field }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $autocomplete }}"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                    @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>

        <button type="submit" class="rounded-lg bg-primary-700 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer</button>
    </form>
@endsection
