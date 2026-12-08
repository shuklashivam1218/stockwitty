<?php

namespace Tests\Feature;

use App\Helpers\Privilege;
use App\Models\NewsArticle;
use App\Models\StockArticle;
use App\Models\UnlistedStock;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Public news pages rendered from news_articles: the hub (/news/, with
 * ?category= and ?page=) and the story page (/news/{slug}/), plus the
 * sitemap and llms.txt entries. DatabaseTransactions only — never
 * RefreshDatabase.
 */
class NewsPublicTest extends TestCase
{
    use DatabaseTransactions;

    private int $minutes = 0;

    /** Published stories, each a minute older than the last so ordering is stable. */
    private function makeStory(array $attrs = []): NewsArticle
    {
        return NewsArticle::create($attrs + [
            'title'        => 'Public news ' . uniqid(),
            'slug'         => 'public-news-' . uniqid(),
            'category'     => 'ipo',
            'summary'      => 'Card summary.',
            'content'      => '<h2>What happened</h2><p>Body.</p><h2>Why it matters</h2><p>More.</p>',
            'status'       => NewsArticle::STATUS_PUBLISHED,
            'published_at' => now()->addDay()->subMinutes($this->minutes++),
        ]);
    }

    private function actingAsAuthor(): static
    {
        (new \ReflectionProperty(Privilege::class, 'cache'))->setValue(null, null);
        $user = User::create([
            'name' => 'News Previewer', 'email' => 'npreview_' . uniqid() . '@example.test',
            'phone' => '9' . random_int(100000000, 999999999), 'unlisted_user_type' => 'unlisted',
            'password' => 'secret-password', 'privilege' => ['author' => true],
        ]);

        return $this->withSession(['uid' => $user->uid]);
    }

    public function test_hub_leads_with_the_top_story_and_hides_drafts(): void
    {
        $latest   = $this->makeStory(['title' => 'Newest story']);
        $this->makeStory(['title' => 'Picked top story', 'is_featured' => true, 'callout' => 'Callout on the dark panel']);
        $draft    = $this->makeStory(['title' => 'Unpublished scoop', 'status' => NewsArticle::STATUS_DRAFT, 'published_at' => null]);

        $this->get('/news/')
            ->assertOk()
            ->assertSee('<title>Pre-IPO, IPO &amp; Unlisted Market News | StocksWitty</title>', false)
            ->assertSeeInOrder(['Top story · IPO', 'Picked top story', 'Callout on the dark panel', 'Newest story'])
            ->assertSee('href="' . $latest->url() . '"', false)
            ->assertDontSee($draft->title)
            ->assertSee('<link rel="canonical" href="' . rtrim(config('app.url'), '/') . '/news/" />', false);
    }

    public function test_category_filter_and_paging(): void
    {
        $mf = $this->makeStory(['title' => 'Fund flows story', 'category' => 'mutual-funds']);
        foreach (range(1, 11) as $i) {
            $this->makeStory(['title' => "IPO story {$i}"]);
        }

        // Only categories with stories are offered, as links (not client-side toggles).
        $this->get('/news/')
            ->assertSee('href="/news/?category=mutual-funds#stories"', false)
            ->assertDontSee('href="/news/?category=startup-funding#stories"', false);

        $this->get('/news/?category=mutual-funds')
            ->assertOk()
            ->assertSee('<title>Mutual Funds News | StocksWitty</title>', false)
            ->assertSee($mf->title)
            ->assertDontSee('IPO story 1<', false)
            ->assertDontSee('Top story ·');

        $this->get('/news/?category=crypto')->assertNotFound();
        $this->get('/news/?category=startup-funding')->assertNotFound();

        // 12+ published: top story + 9 on page one, the rest on page two.
        $this->get('/news/?category=ipo&page=2')
            ->assertOk()
            ->assertSee('<title>IPO News — Page 2 | StocksWitty</title>', false)
            ->assertSee('?category=ipo&amp;page=2', false);
        $this->get('/news/?page=99')->assertNotFound();
    }

    public function test_in_page_requests_get_just_the_listing(): void
    {
        $story = $this->makeStory();

        $this->get('/news/', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertHeader('Vary', 'X-Requested-With')
            ->assertSee('data-blog-status', false)
            ->assertSee($story->title)
            ->assertDontSee('<html', false);
    }

    public function test_story_page_renders_the_news_blocks(): void
    {
        $stock = UnlistedStock::create([
            'UL_STOCKS_COMPNAME' => 'News Page Co', 'UL_STOCKS_SLUG' => 'news-page-co-' . uniqid(),
            'UL_STOCKS_COMPNAME_TYPE' => 'unlisted', 'UL_STOCKS_STATUS' => '1',
        ]);
        $thesis = StockArticle::create([
            'ul_stocks_fincode' => $stock->UL_STOCKS_FINCODE, 'type' => 'thesis', 'title' => 'News Page Co: Investment Thesis',
            'status' => 'published', 'published_at' => now(),
        ]);
        $story = $this->makeStory([
            'title'       => 'NSE India inches closer to IPO',
            'watch_items' => ['The DRHP itself', 'Regulator observations'],
            'callout'     => 'SEBI no-objection granted',
        ]);
        $story->unlistedStocks()->sync([$stock->UL_STOCKS_FINCODE]);

        $this->get($story->url())
            ->assertOk()
            ->assertSee('<h1 class="mt-5 text-3xl font-bold leading-tight text-foreground sm:text-[2.75rem]">NSE India inches closer to IPO</h1>', false)
            ->assertSee('StocksWitty Newsroom')
            ->assertSee('sm:text-2xl">SEBI no-objection granted</p>', false)
            ->assertSee('"@type":"NewsArticle"', false)
            ->assertSee('href="/news/?category=ipo"', false)
            ->assertSee('Share this story')
            ->assertSeeInOrder(['What happened', 'Why it matters', 'What we&#039;d wait to confirm', 'The DRHP itself', 'Regulator observations'], false)
            ->assertSee('href="#watch"', false)
            ->assertSee('News Page Co unlisted share price &amp; details', false)
            ->assertSee('href="' . $thesis->url() . '"', false);

        $story->update(['byline' => 'Priya S.']);
        $this->get($story->url())->assertSee('Priya S.')->assertDontSee('StocksWitty Newsroom');
    }

    public function test_drafts_trash_and_unknown_slugs_are_404(): void
    {
        $draft   = $this->makeStory(['status' => NewsArticle::STATUS_DRAFT, 'published_at' => null]);
        $trashed = $this->makeStory();
        $trashed->delete();

        $this->get($draft->url())->assertNotFound();
        $this->get($trashed->url())->assertNotFound();
        $this->get('/news/no-such-story/')->assertNotFound();
    }

    public function test_old_slug_redirects_permanently(): void
    {
        $story = $this->makeStory(['slug' => 'zepto-raises-' . uniqid()]);
        $old   = $story->slug;
        $story->rememberOldSlug('zepto-round-closes-' . $story->id);
        $story->update(['slug' => 'zepto-round-closes-' . $story->id]);

        $this->get("/news/{$old}/")->assertRedirect($story->url())->assertStatus(301);
    }

    public function test_preview_is_admin_only_and_not_indexed(): void
    {
        $draft = $this->makeStory(['status' => NewsArticle::STATUS_DRAFT, 'published_at' => null]);

        $this->get("/admin/news/{$draft->id}/preview")->assertRedirect(route('login'));

        $this->actingAsAuthor()->get("/admin/news/{$draft->id}/preview")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('draft — not visible to the public')
            ->assertDontSee('"@type":"NewsArticle"', false);

        $this->actingAsAuthor()->get("/admin/news/{$draft->id}/edit")
            ->assertSee(route('admin.news.preview', $draft->id), false);
    }

    public function test_sitemap_and_llms_list_published_stories(): void
    {
        $story = $this->makeStory(['title' => 'Sitemap [bracket] story']);
        $draft = $this->makeStory(['status' => NewsArticle::STATUS_DRAFT, 'published_at' => null]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>https://www.stockswitty.com' . $story->url() . '</loc>', false)
            ->assertDontSee($draft->url(), false)
            ->assertDontSee('?category=', false);

        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('- [Sitemap bracket story](https://www.stockswitty.com' . $story->url() . ')', false)
            ->assertDontSee($draft->url(), false);
    }

    public function test_markdown_twin_of_hub_and_story(): void
    {
        $story = $this->makeStory(['title' => 'Markdown twin story']);

        $this->get('/news.md')->assertOk()->assertSee('Markdown twin story');
        $this->get(rtrim($story->url(), '/') . '.md')->assertOk()->assertSee('Markdown twin story');
    }
}
