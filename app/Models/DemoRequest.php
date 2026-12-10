<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemoRequest extends Model
{
    /** Étapes du suivi commercial d'un lead : code => [libellé, classes du badge]. */
    public const STATUSES = [
        'new'       => ['label' => 'Nouveau',   'badge' => 'bg-blue-50 text-blue-700 ring-blue-200'],
        'contacted' => ['label' => 'Contacté',  'badge' => 'bg-amber-50 text-amber-700 ring-amber-200'],
        'demo_done' => ['label' => 'Démo faite', 'badge' => 'bg-violet-50 text-violet-700 ring-violet-200'],
        'won'       => ['label' => 'Gagné',     'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'lost'      => ['label' => 'Perdu',     'badge' => 'bg-gray-100 text-gray-600 ring-gray-200'],
    ];

    /** Produits proposés dans le formulaire de démo : valeur => libellé. */
    public const PRODUCTS = [
        'avocatique-x'      => 'Avocatique X',
        'avocatique-web'    => 'Avocatique Web',
        'vote-electronique' => 'Vote électronique',
        'hotel-os'          => 'Digiverse Hotel OS',
        'ia'                => 'Expertise & intégration IA',
        'sur-mesure'        => 'Application sur-mesure',
        'digiveille'        => 'Digiveille / Solutions RAD',
        'autre'             => 'Autre besoin',
    ];

    /** Statuts de clôture : plus de relance à prévoir. */
    public const CLOSED = ['won', 'lost'];

    protected $fillable = ['name', 'email', 'phone', 'company', 'product', 'message', 'locale', 'status', 'contacted_at', 'next_action_at', 'next_action'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'contacted_at' => 'datetime',
            'next_action_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(fn (DemoRequest $demo) => $demo->log('created', userId: null));
    }

    public function activities(): HasMany
    {
        return $this->hasMany(DemoRequestActivity::class)->latest('created_at')->latest('id');
    }

    /** Ajoute une entrée au journal (auteur : l'administrateur connecté par défaut). */
    public function log(string $type, array $data = [], int|null|false $userId = false): DemoRequestActivity
    {
        return $this->activities()->create([
            'type'    => $type,
            'data'    => $data ?: null,
            'user_id' => $userId === false ? auth()->id() : $userId,
        ]);
    }

    public function productLabel(): ?string
    {
        return $this->product ? (self::PRODUCTS[$this->product] ?? $this->product) : null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]['label'] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return self::STATUSES[$this->status]['badge'] ?? self::STATUSES['lost']['badge'];
    }

    public function followUpOverdue(): bool
    {
        return $this->next_action_at !== null && $this->next_action_at->isPast() && ! $this->next_action_at->isToday();
    }

    /** Relances à faire aujourd'hui ou en retard. */
    public function scopeFollowUpDue(Builder $query): Builder
    {
        return $query->whereNotNull('next_action_at')->where('next_action_at', '<=', now()->endOfDay());
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('company', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%"));
    }
}
