<?php

namespace App\Models;

use App\Models\Concerns\HasSlugHistory;
use App\Models\Concerns\IsArticle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A news story, written in the CMS like a blog post. It lives at
 * /news/{slug}/ and is listed on the /news/ hub, filtered by category.
 */
class NewsArticle extends Model
{
    use HasSlugHistory;
    use IsArticle;
    use SoftDeletes;

    protected $fillable = [
        'category',
        'title',
        'slug',
        'summary',
        'intro',
        'content',
        'featured_image',
        'featured_image_alt',
        'hero_icon',
        'chips',
        'takeaways',
        'faqs',
        'sources',
        'video',
        'related_post_ids',
        'callout',
        'watch_items',
        'byline',
        'lead_heading',
        'lead_subtext',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'status',
        'is_featured',
        'published_at',
        'created_by',
        'published_by',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'watch_items' => 'array',
        ];
    }

    /** slug => label, from config/news.php. */
    public static function categories(): array
    {
        return config('news.categories');
    }

    public function categoryLabel(): ?string
    {
        return static::categories()[$this->category] ?? null;
    }

    public function scopeInCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function bylineLabel(): string
    {
        return $this->byline ?: config('news.default_byline');
    }

    public function unlistedStocks()
    {
        return $this->belongsToMany(
            UnlistedStock::class,
            'news_article_unlisted_stock',
            'news_article_id',
            'ul_stocks_fincode',
            'id',
            'UL_STOCKS_FINCODE'
        );
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(NewsSlugRedirect::class, 'news_article_id');
    }

    public function url(): string
    {
        return '/news/' . $this->slug . '/';
    }
}
