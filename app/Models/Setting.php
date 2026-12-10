<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Réglages modifiables depuis le back office (clé => valeur).
 * Toutes les valeurs sont lues en une requête puis mises en cache.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'settings.all';

    /**
     * Copie mémoire des réglages, liée au conteneur en « scoped » (voir AppServiceProvider) :
     * elle est remise à zéro entre deux requêtes / tâches de file d'attente, contrairement
     * à une propriété statique qui resterait figée dans un processus de longue durée.
     */
    public const MEMO = 'settings.values';

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all_()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    /** Valeur chiffrée en base (ex. clé privée d'un compte de service). */
    public static function getEncrypted(string $key): ?string
    {
        $value = self::get($key);

        try {
            return $value === null ? null : Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function set(string $key, ?string $value, bool $encrypt = false): void
    {
        if ($value === null || $value === '') {
            static::whereKey($key)->delete();
        } else {
            static::updateOrCreate(['key' => $key], ['value' => $encrypt ? Crypt::encryptString($value) : $value]);
        }

        self::flush();
    }

    public static function flush(): void
    {
        app()->forgetInstance(self::MEMO);
        Cache::forget(self::CACHE_KEY);
    }

    /** Toutes les valeurs (cache applicatif) ; appelé une fois par requête via le conteneur. */
    public static function loadAll(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());
        } catch (\Throwable) {
            // Table absente (migrations non lancées) : le site doit continuer à fonctionner.
            return [];
        }
    }

    private static function all_(): array
    {
        return app(self::MEMO);
    }
}
