@extends('admin.layout')

@section('title', 'Administrateurs')

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white xl:col-span-2">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-start font-medium">Nom</th>
                        <th class="hidden px-5 py-3 text-start font-medium sm:table-cell">Dernière connexion</th>
                        <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($users as $user)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-medium text-gray-900">
                                    {{ $user->name }}
                                    @if ($user->is(auth()->user())) <span class="ms-1 text-xs font-normal text-gray-500">(vous)</span> @endif
                                </p>
                                <p class="text-xs text-gray-500">{{ $user->email }}</p>
                            </td>
                            <td class="hidden px-5 py-3 text-gray-500 sm:table-cell">{{ $user->last_login_at?->diffForHumans() ?? 'Jamais' }}</td>
                            <td class="px-5 py-3 text-end">
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Supprimer le compte de {{ $user->name }} ?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Supprimer</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4 rounded-xl border border-gray-200 bg-white p-5">
            @csrf
            <h2 class="font-semibold text-gray-900">Ajouter un administrateur</h2>
            @foreach ([
                ['name', 'Nom', 'text', 'name'],
                ['email', 'Email', 'email', 'email'],
                ['password', 'Mot de passe', 'password', 'new-password'],
                ['password_confirmation', 'Confirmation', 'password', 'new-password'],
            ] as [$field, $label, $type, $autocomplete])
                <div>
                    <label for="new_{{ $field }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
                    <input id="new_{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
                           @if ($type !== 'password') value="{{ old($field) }}" @endif
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                    @error($field, 'createUser') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <p class="text-xs text-gray-500">10 caractères minimum.</p>
            <button type="submit" class="w-full rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Ajouter</button>
        </form>
    </div>
@endsection
