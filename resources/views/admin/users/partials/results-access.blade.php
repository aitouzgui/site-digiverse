{{-- Droit sur les résultats : badge + bouton Autoriser/Retirer (colonne sur écran large, sous le nom sur mobile). --}}
<div class="flex flex-wrap items-center gap-2">
    @if ($user->can_manage_results)
        <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-800 ring-1 ring-inset ring-primary-200">
            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 118 0v4"/></svg>
            Saisit et publie
        </span>
        @unless ($user->hasTwoFactor())
            <span class="whitespace-nowrap rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-200"
                  title="Le droit ne s’applique qu’une fois la double authentification activée sur ce compte.">2FA à activer</span>
        @endunless
    @else
        <span class="whitespace-nowrap rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-200">Lecture seule</span>
    @endif
    @if ($canManageResults)
        <form method="POST" action="{{ route('admin.users.results-access', $user) }}"
              data-confirm="{{ $user->can_manage_results ? 'Retirer à '.$user->name.' le droit de saisir et publier les résultats ?' : 'Autoriser '.$user->name.' à saisir et publier les résultats ?' }}">
            @csrf @method('PUT')
            <input type="hidden" name="can_manage_results" value="{{ $user->can_manage_results ? 0 : 1 }}">
            <button type="submit" class="text-xs font-medium text-primary-700 hover:underline">{{ $user->can_manage_results ? 'Retirer' : 'Autoriser' }}</button>
        </form>
    @endif
</div>
