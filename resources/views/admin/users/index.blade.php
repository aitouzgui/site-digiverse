@extends('admin.layout')

@section('title', 'Administrateurs')

@section('content')
    @php
        $canManageResults = auth()->user()->can('manage-results');
        $canManageUsers = auth()->user()->can('manage-users');
    @endphp
    @unless ($canManageUsers)
        <p class="mb-6 rounded-lg bg-gray-100 px-4 py-3 text-sm text-gray-700 ring-1 ring-inset ring-gray-200" role="status">
            <strong class="font-semibold">Lecture seule.</strong> Seuls les administrateurs désignés peuvent ajouter ou supprimer des comptes.
        </p>
    @endunless
    <div class="grid grid-cols-1 gap-6 {{ $canManageUsers ? 'xl:grid-cols-3' : '' }}">
        <section class="overflow-x-auto rounded-xl border border-gray-200 bg-white {{ $canManageUsers ? 'xl:col-span-2' : '' }}">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-start font-medium">Nom</th>
                        <th class="hidden px-5 py-3 text-start font-medium sm:table-cell">Résultats du scrutin</th>
                        <th class="hidden px-5 py-3 text-start font-medium sm:table-cell">Administrateurs</th>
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
                                <p class="break-all text-xs text-gray-500">{{ $user->email }}</p>
                                <div class="mt-2 space-y-1 sm:hidden">
                                    @include('admin.users.partials.results-access')
                                    @include('admin.users.partials.users-access')
                                </div>
                            </td>
                            <td class="hidden px-5 py-3 sm:table-cell">
                                @include('admin.users.partials.results-access')
                            </td>
                            <td class="hidden px-5 py-3 sm:table-cell">
                                @include('admin.users.partials.users-access')
                            </td>
                            <td class="hidden px-5 py-3 text-gray-500 sm:table-cell">{{ $user->last_login_at?->diffForHumans() ?? 'Jamais' }}</td>
                            <td class="px-5 py-3 text-end">
                                @if ($canManageUsers && ! $user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Supprimer le compte de {{ $user->name }} ?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Supprimer</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        @if ($canManageUsers)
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
            @if ($canManageResults)
                <label class="flex items-start gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="can_manage_results" value="1" @checked(old('can_manage_results')) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-700">
                    <span>Peut saisir et publier les résultats du scrutin <span class="block text-xs text-gray-500">Sinon, il les consulte en lecture seule.</span></span>
                </label>
            @endif
            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="checkbox" name="can_manage_users" value="1" @checked(old('can_manage_users')) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-700">
                <span>Peut ajouter et supprimer des administrateurs <span class="block text-xs text-gray-500">Sinon, il voit la liste en lecture seule.</span></span>
            </label>
            <button type="submit" class="w-full rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Ajouter</button>
        </form>
        @endif
    </div>
@endsection
