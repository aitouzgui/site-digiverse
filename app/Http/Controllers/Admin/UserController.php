<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::where('is_admin', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validateWithBag('createUser', [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        // Seul un administrateur qui a déjà le droit sur les résultats peut l'accorder.
        $results = $request->boolean('can_manage_results') && $request->user()->can('manage-results');
        $users = $request->boolean('can_manage_users');
        // Compte et entrée au journal ensemble : jamais de droit accordé sans trace.
        $user = DB::transaction(function () use ($validated, $results, $users) {
            $user = User::create([...$validated, 'is_admin' => true, 'can_manage_results' => $results, 'can_manage_users' => $users]);
            if ($results) {
                $this->logAccess('results_access_granted', $user);
            }

            return $user;
        });
        $this->logAccount('Administrateur créé', $request->user(), $user);

        return back()->with('status', 'Administrateur ajouté.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }

        // Sinon, un administrateur sans ce droit pourrait écarter ceux qui l'ont.
        if ($user->can_manage_results && $request->user()->cannot('manage-results')) {
            return back()->withErrors(['user' => 'Seul un administrateur qui gère les résultats du scrutin peut supprimer ce compte.']);
        }
        if ($user->can_manage_results && $this->isLastResultsManager($user)) {
            return back()->withErrors(['user' => 'C’est le seul administrateur qui peut gérer les résultats du scrutin : accordez d’abord ce droit à quelqu’un d’autre.']);
        }

        $user->delete();
        $this->logAccount('Administrateur supprimé', $request->user(), $user);

        return back()->with('status', 'Administrateur supprimé.');
    }

    /** Accorde ou retire le droit de saisir, importer et publier les résultats du scrutin. */
    public function resultsAccess(Request $request, User $user)
    {
        abort_unless($user->is_admin, 404);
        $grant = $request->boolean('can_manage_results');

        if (! $grant && $user->can_manage_results && $this->isLastResultsManager($user)) {
            return back()->withErrors(['user' => 'Il faut au moins un administrateur qui puisse gérer les résultats du scrutin.']);
        }
        if ($grant === $user->can_manage_results) {
            return back();
        }

        DB::transaction(function () use ($user, $grant) {
            $user->forceFill(['can_manage_results' => $grant])->save();
            $this->logAccess($grant ? 'results_access_granted' : 'results_access_revoked', $user);
        });

        return back()->with('status', $grant
            ? "{$user->name} peut maintenant saisir et publier les résultats."
            : "{$user->name} ne peut plus que consulter les résultats.");
    }

    /** Accorde ou retire le droit de créer et supprimer des administrateurs. */
    public function usersAccess(Request $request, User $user)
    {
        abort_unless($user->is_admin, 404);
        $grant = $request->boolean('can_manage_users');

        if (! $grant && $user->can_manage_users && $this->isLastUsersManager($user)) {
            return back()->withErrors(['user' => 'Il faut au moins un administrateur qui puisse gérer les comptes.']);
        }
        if ($grant === $user->can_manage_users) {
            return back();
        }

        $user->forceFill(['can_manage_users' => $grant])->save();
        $this->logAccount($grant ? 'Droit « administrateurs » accordé' : 'Droit « administrateurs » retiré', $request->user(), $user);

        return back()->with('status', $grant
            ? "{$user->name} peut maintenant ajouter et supprimer des administrateurs."
            : "{$user->name} ne peut plus ajouter ni supprimer d’administrateurs.");
    }

    private function isLastUsersManager(User $user): bool
    {
        return ! User::where('is_admin', true)->where('can_manage_users', true)->whereKeyNot($user->id)->exists();
    }

    /** Trace des changements de comptes (journal applicatif) : qui, sur qui, depuis quelle IP. */
    private function logAccount(string $action, User $by, User $target): void
    {
        Log::notice("Back office : {$action}", [
            'by' => $by->email, 'target' => $target->email, 'ip' => request()->ip(),
        ]);
    }

    private function isLastResultsManager(User $user): bool
    {
        return ! User::where('is_admin', true)->where('can_manage_results', true)->whereKeyNot($user->id)->exists();
    }

    /** Les changements de droit figurent au journal du scrutin, avec les résultats. */
    private function logAccess(string $action, User $user): void
    {
        CandidateResultLog::record($action, Candidate::activeCategory(), [['candidate' => "{$user->name} ({$user->email})"]]);
    }
}
