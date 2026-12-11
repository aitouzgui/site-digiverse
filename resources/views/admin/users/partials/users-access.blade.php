{{-- Droit sur les comptes : badge + bouton Autoriser/Retirer (colonne sur écran large, sous le nom sur mobile). --}}
<div class="flex flex-wrap items-center gap-2">
    @if ($user->can_manage_users)
        <span class="whitespace-nowrap rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-800 ring-1 ring-inset ring-primary-200">Ajoute et supprime</span>
    @else
        <span class="whitespace-nowrap rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-200">Non</span>
    @endif
    @if ($canManageUsers)
        <form method="POST" action="{{ route('admin.users.users-access', $user) }}"
              data-confirm="{{ $user->can_manage_users ? 'Retirer à '.$user->name.' le droit d’ajouter et supprimer des administrateurs ?' : 'Autoriser '.$user->name.' à ajouter et supprimer des administrateurs ?' }}">
            @csrf @method('PUT')
            <input type="hidden" name="can_manage_users" value="{{ $user->can_manage_users ? 0 : 1 }}">
            <button type="submit" class="text-xs font-medium text-primary-700 hover:underline">{{ $user->can_manage_users ? 'Retirer' : 'Autoriser' }}</button>
        </form>
    @endif
</div>
