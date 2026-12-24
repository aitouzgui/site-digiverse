<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal du scrutin (append-only) : résultats (voix, élus, publication) et, depuis,
 * candidats (ajout, modification, suppression, import de liste, publication en masse).
 */
class CandidateResultLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'save'            => 'Résultats enregistrés',
        'import'          => 'Voix importées depuis un fichier',
        'publish'         => 'Résultats publiés',
        'unpublish'       => 'Résultats retirés de l’accueil',
        'publish_refused' => 'Publication refusée (voix manquantes)',
        'password_refused' => 'Publication ou retrait refusé (mot de passe incorrect)',
        'results_access_granted' => 'Droit sur les résultats accordé',
        'results_access_revoked' => 'Droit sur les résultats retiré',
        'candidate_created'    => 'Candidat ajouté',
        'candidate_updated'    => 'Candidat modifié',
        'candidate_deleted'    => 'Candidat supprimé',
        'candidates_imported'  => 'Liste de candidats importée',
        'photos_imported'      => 'Photos importées depuis un ZIP',
        'candidates_published' => 'Candidats publiés',
        'candidates_hidden'    => 'Candidats masqués',
    ];

    /** Actions qui portent sur les candidats (et non sur les résultats). */
    public const CANDIDATE_ACTIONS = ['candidate_created', 'candidate_updated', 'candidate_deleted', 'candidates_imported', 'photos_imported', 'candidates_published', 'candidates_hidden'];

    /** Écrit une entrée au nom de l'administrateur connecté. */
    public static function record(string $action, string $category, ?array $changes = null): self
    {
        $user = request()->user();

        return self::create([
            'user_id' => $user?->id, 'user_email' => $user?->email, 'ip' => request()->ip(),
            'action' => $action, 'category' => $category, 'changes' => $changes ?: null,
        ]);
    }

    protected $fillable = ['user_id', 'user_email', 'action', 'category', 'changes', 'ip'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
