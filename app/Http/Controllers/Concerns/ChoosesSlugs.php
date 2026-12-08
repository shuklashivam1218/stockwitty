<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The URL slug field of the blog and news editors. The model (HasSlugHistory)
 * knows which slugs are taken; this turns what the author typed into one.
 */
trait ChoosesSlugs
{
    /** The model class whose slugs this editor manages, e.g. BlogPost::class. */
    abstract protected function slugModel(): string;

    /**
     * The slug the author typed, normalised — or null if the field was left
     * blank. Refused (not silently suffixed) when another article has it now
     * or used to have it, so the author always knows the exact URL they get.
     */
    protected function requestedSlug(Request $request, ?Model $article = null): ?string
    {
        $request->validate(['slug' => 'nullable|string|max:200']);

        $slug = Str::slug((string) $request->input('slug', ''));
        if ($slug === '') {
            return null;
        }

        $model = $this->slugModel();
        if ($model::slugTaken($slug, $article?->getKey())) {
            $path = (new $model)->forceFill(['slug' => $slug])->url();

            throw ValidationException::withMessages([
                'slug' => "{$path} is already used by another article (or redirects to one). Pick a different URL.",
            ]);
        }

        return $slug;
    }
}
