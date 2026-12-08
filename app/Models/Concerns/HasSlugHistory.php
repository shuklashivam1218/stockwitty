<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A slug that can change without breaking links: every slug an article
 * used to have is kept in its redirects table (old_slug + the article's id),
 * and no other article may take a slug that is in use or still redirects.
 * Shared by blog posts and news stories; the using model has a `slug`
 * column, SoftDeletes and a slugRedirects() relation.
 */
trait HasSlugHistory
{
    abstract public function slugRedirects(): HasMany;

    /** In use by another article (trashed ones too), or an old slug that still redirects to one. */
    public static function slugTaken(string $slug, ?int $ignoreId = null): bool
    {
        $redirects  = (new static)->slugRedirects();
        $foreignKey = $redirects->getForeignKeyName();

        $usedByArticle = static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();

        $usedByRedirect = $redirects->getRelated()->newQuery()
            ->where('old_slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where($foreignKey, '!=', $ignoreId))
            ->exists();

        return $usedByArticle || $usedByRedirect;
    }

    /** A free slug made from $source, with a -2/-3 suffix if needed. */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'post';
        $slug = $base;
        $n    = 2;

        while (static::slugTaken($slug, $ignoreId)) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }

    /** Call before switching to $newSlug: the current slug starts redirecting here. */
    public function rememberOldSlug(string $newSlug): void
    {
        // Taking back one of this article's own old slugs: that redirect would now loop.
        $this->slugRedirects()->where('old_slug', $newSlug)->delete();

        $redirects = $this->slugRedirects();
        $redirects->getRelated()->newQuery()->updateOrCreate(
            ['old_slug' => $this->slug],
            [$redirects->getForeignKeyName() => $this->getKey()]
        );
    }

    /** The published article an old slug now belongs to, or null. */
    public static function movedFrom(string $slug): ?static
    {
        $redirects = (new static)->slugRedirects();
        $id = $redirects->getRelated()->newQuery()->where('old_slug', $slug)->value($redirects->getForeignKeyName());

        return $id ? static::published()->find($id) : null;
    }
}
