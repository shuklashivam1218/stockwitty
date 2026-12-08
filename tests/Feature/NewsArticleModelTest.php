<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\NewsArticle;
use App\Models\NewsSlugRedirect;
use App\Models\UnlistedStock;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * News stories: shared article behaviour, categories, stock links and slug
 * history. Uses DatabaseTransactions against the local MySQL DB — never
 * RefreshDatabase.
 */
class NewsArticleModelTest extends TestCase
{
    use DatabaseTransactions;

    private function makeStory(array $attrs = []): NewsArticle
    {
        return NewsArticle::create($attrs + [
            'title' => 'Story ' . uniqid(),
            'slug'  => 'story-' . uniqid(),
        ]);
    }

    public function test_story_shares_the_blog_post_behaviour(): void
    {
        $story = $this->makeStory([
            'slug'        => 'nse-gets-noc-' . uniqid(),
            'category'    => 'ipo',
            'content'     => '<p>' . str_repeat('word ', 450) . '</p>',
            'faqs'        => [['tab' => 'Basics', 'q' => 'Q?', 'a' => 'A.']],
            'watch_items' => ['The DRHP itself', 'Regulator observations'],
            'callout'     => 'NSE India: SEBI no-objection granted',
        ])->fresh();

        $this->assertSame(NewsArticle::STATUS_DRAFT, $story->status);
        $this->assertFalse($story->is_featured);
        $this->assertSame('3 min read', $story->readLabel());
        $this->assertSame(['Basics'], $story->faqTabs());
        $this->assertSame(['The DRHP itself', 'Regulator observations'], $story->watch_items);
        $this->assertSame("/news/{$story->slug}/", $story->url());

        $this->assertFalse(NewsArticle::published()->whereKey($story->id)->exists());
        $story->update(['status' => NewsArticle::STATUS_PUBLISHED, 'published_at' => now()]);
        $this->assertTrue(NewsArticle::published()->whereKey($story->id)->exists());
        $this->assertSame(BlogPost::STATUSES, NewsArticle::STATUSES);
    }

    public function test_categories_come_from_config(): void
    {
        $this->assertSame(
            ['ipo' => 'IPO', 'unlisted-shares' => 'Unlisted', 'startup-funding' => 'Startup Funding', 'mutual-funds' => 'Mutual Funds'],
            NewsArticle::categories()
        );

        $ipo  = $this->makeStory(['category' => 'ipo']);
        $none = $this->makeStory();

        $this->assertSame('IPO', $ipo->categoryLabel());
        $this->assertNull($none->categoryLabel());
        $this->assertTrue(NewsArticle::inCategory('ipo')->whereKey($ipo->id)->exists());
        $this->assertFalse(NewsArticle::inCategory('ipo')->whereKey($none->id)->exists());
    }

    public function test_byline_falls_back_to_the_newsroom(): void
    {
        $this->assertSame('StocksWitty Newsroom', $this->makeStory()->bylineLabel());
        $this->assertSame('Priya S.', $this->makeStory(['byline' => 'Priya S.'])->bylineLabel());
    }

    public function test_stocks_and_author_relations(): void
    {
        $stock = UnlistedStock::create([
            'UL_STOCKS_COMPNAME'      => 'News Test Co',
            'UL_STOCKS_SLUG'          => 'news-test-co-' . uniqid(),
            'UL_STOCKS_COMPNAME_TYPE' => 'unlisted',
            'UL_STOCKS_STATUS'        => '1',
        ]);
        $author = User::create([
            'name' => 'News Tester', 'email' => 'news_' . uniqid() . '@example.test',
            'phone' => '9' . random_int(100000000, 999999999), 'unlisted_user_type' => 'unlisted',
            'password' => 'secret-password', 'privilege' => ['author' => true],
        ]);

        $story = $this->makeStory(['created_by' => $author->uid]);
        $story->unlistedStocks()->sync([$stock->UL_STOCKS_FINCODE]);

        $this->assertSame(['News Test Co'], $story->unlistedStocks()->pluck('UL_STOCKS_COMPNAME')->all());
        $this->assertSame('News Tester', $story->author->name);

        // Removing the author keeps the story; the byline never depended on them.
        $author->delete();
        $this->assertNull($story->fresh()->created_by);
    }

    public function test_slug_history_redirects_and_blocks_reuse(): void
    {
        $story = $this->makeStory(['title' => 'Zepto raises', 'slug' => 'zepto-raises-' . uniqid()]);
        $old   = $story->slug;

        $story->rememberOldSlug('zepto-round-closes');
        $story->update(['slug' => 'zepto-round-closes']);

        $this->assertSame($story->id, NewsSlugRedirect::where('old_slug', $old)->value('news_article_id'));
        $this->assertTrue(NewsArticle::slugTaken($old));
        $this->assertFalse(NewsArticle::slugTaken($old, $story->id));
        $this->assertSame('zepto-round-closes-2', NewsArticle::uniqueSlug('Zepto Round Closes'));

        // Only a published story is a redirect target.
        $this->assertNull(NewsArticle::movedFrom($old));
        $story->update(['status' => 'published', 'published_at' => now()]);
        $this->assertSame($story->id, NewsArticle::movedFrom($old)?->id);

        // Taking an old slug back removes its redirect rather than looping.
        $story->rememberOldSlug($old);
        $story->update(['slug' => $old]);
        $this->assertSame($story->id, NewsSlugRedirect::where('old_slug', 'zepto-round-closes')->value('news_article_id'));
        $this->assertFalse(NewsSlugRedirect::where('old_slug', $old)->exists());

        // Blog and news slugs live apart: a blog post may use the same slug.
        $this->assertFalse(BlogPost::slugTaken('zepto-round-closes'));
    }

    public function test_slug_is_unique_even_when_trashed(): void
    {
        $story = $this->makeStory();
        $story->delete();

        $this->assertTrue(NewsArticle::slugTaken($story->slug));
        $this->expectException(QueryException::class);
        $this->makeStory(['slug' => $story->slug]);
    }
}
