<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Article de blog (Markdown), publié dans une seule langue. */
class Post extends Model
{
    protected $fillable = ['locale', 'title', 'slug', 'excerpt', 'meta_description', 'body', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Articles visibles : date de publication passée (une date future = programmé). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Au moins un article publié dans la langue (courante par défaut) ? Sert à masquer le lien
     * « Blog » et à retirer la page du sitemap tant que le blog est vide.
     * Base indisponible : on répond « non » (erreur journalisée) plutôt que de casser la landing.
     */
    public static function hasPublished(?string $locale = null): bool
    {
        $locale ??= app()->getLocale();

        return rescue(fn () => static::published()->where('locale', $locale)->exists(), false);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->published_at !== null && $this->published_at->isFuture();
    }

    /** HTML de l'article. Le HTML brut saisi est retiré et les liens dangereux neutralisés. */
    public function html(): string
    {
        return Str::markdown($this->body, [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /** Description pour les moteurs de recherche : champ dédié, sinon chapô, sinon début du texte. */
    public function seoDescription(): string
    {
        $text = $this->meta_description ?: $this->excerpt ?: strip_tags($this->html());

        return Str::limit(trim(preg_replace('/\s+/', ' ', $text)), 155);
    }

    public function readingMinutes(): int
    {
        // Découpage sur les espaces (str_word_count ignore les mots arabes).
        $words = preg_split('/\s+/u', trim(strip_tags($this->html())), -1, PREG_SPLIT_NO_EMPTY);

        return max(1, (int) ceil(count($words) / 200));
    }

    public function url(): string
    {
        return Locales::route('blog.show', ['slug' => $this->slug], $this->locale);
    }
}
