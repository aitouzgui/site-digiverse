<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Entrée du journal d'une demande de démo (qui a fait quoi, quand). */
class DemoRequestActivity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['demo_request_id', 'user_id', 'type', 'data'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function demoRequest(): BelongsTo
    {
        return $this->belongsTo(DemoRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Auteur affiché : l'administrateur, ou le site pour les entrées automatiques. */
    public function authorName(): string
    {
        if ($this->user_id === null) {
            return $this->type === 'created' ? 'Formulaire du site' : 'Système';
        }

        return $this->user?->name ?? 'Compte supprimé';
    }

    /** Phrase décrivant l'entrée (le texte libre d'une note est affiché à part). */
    public function summary(): string
    {
        $label = fn (?string $status) => DemoRequest::STATUSES[$status]['label'] ?? $status;
        $date = fn (?string $iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->translatedFormat('d M Y à H:i') : '';

        return match ($this->type) {
            'created'          => 'Demande reçue',
            'status'           => 'Statut : '.$label($this->data['from'] ?? null).' → '.$label($this->data['to'] ?? null),
            'note'             => 'Note',
            'follow_up_set'    => 'Relance prévue le '.$date($this->data['at'] ?? null),
            'follow_up_done'   => 'Relance effectuée',
            'follow_up_cleared' => 'Relance annulée',
            default            => $this->type,
        };
    }
}
