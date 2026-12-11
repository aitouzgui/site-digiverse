<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'is_admin', 'can_manage_results', 'can_manage_users'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Double authentification activée (secret confirmé par un premier code). */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /**
     * Vérifie un code de l'application ; le pas de temps accepté est retenu pour
     * qu'un même code ne serve qu'une fois.
     */
    public function verifyTwoFactorCode(string $code): bool
    {
        $step = \App\Support\Totp::verify((string) $this->two_factor_secret, $code, $this->two_factor_last_step);
        if ($step === null) {
            return false;
        }

        // Mise à jour conditionnelle : si deux requêtes envoient le même code au même instant,
        // une seule « gagne » la ligne, l'autre est refusée.
        $won = static::whereKey($this->getKey())
            ->where(fn ($q) => $q->whereNull('two_factor_last_step')->orWhere('two_factor_last_step', '<', $step))
            ->update(['two_factor_last_step' => $step]);
        if ($won !== 1) {
            return false;
        }
        $this->forceFill(['two_factor_last_step' => $step])->syncOriginalAttribute('two_factor_last_step');

        return true;
    }

    /** Génère 8 codes de secours : renvoyés en clair une seule fois, seule leur empreinte est gardée. */
    public function regenerateRecoveryCodes(): array
    {
        $codes = collect(range(1, 8))->map(fn () => strtolower(\Illuminate\Support\Str::random(5).'-'.\Illuminate\Support\Str::random(5)))->all();
        $this->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)])->save();

        return $codes;
    }

    /** Consomme un code de secours (usage unique). */
    public function useRecoveryCode(string $code): bool
    {
        $hash = hash('sha256', strtolower(trim($code)));
        $codes = $this->two_factor_recovery_codes ?? [];
        $index = collect($codes)->search(fn ($stored) => hash_equals($stored, $hash));
        if ($index === false) {
            return false;
        }
        unset($codes[$index]);

        // Mise à jour conditionnelle : la ligne n'est modifiée que si la liste lue n'a pas changé
        // entre-temps. Deux requêtes envoyant le même code au même instant : une seule passe.
        $read = $this->getRawOriginal('two_factor_recovery_codes');
        $this->forceFill(['two_factor_recovery_codes' => array_values($codes)]);
        $written = $this->getAttributes()['two_factor_recovery_codes'];
        $won = static::whereKey($this->getKey())
            ->where('two_factor_recovery_codes', $read)
            ->toBase()
            ->update(['two_factor_recovery_codes' => $written, 'updated_at' => now()]);
        if ($won !== 1) {
            $this->refresh();

            return false;
        }
        $this->syncOriginalAttribute('two_factor_recovery_codes');

        return true;
    }

    public function disableTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null, 'two_factor_last_step' => null,
        ])->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'can_manage_results' => 'boolean',
            'can_manage_users' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
        ];
    }
}
