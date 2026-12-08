<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The hand-written NSE story imported into news_articles by the
 * 2026_12_08_100003 data migration. DatabaseTransactions only — never
 * RefreshDatabase.
 */
class NewsImportTest extends TestCase
{
    use DatabaseTransactions;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_08_100003_import_static_news_articles.php');
    }

    public function test_nse_story_is_published_at_its_old_url_and_date(): void
    {
        $story = NewsArticle::where('slug', 'nse-ipo-sebi-noc-2026')->firstOrFail();

        $this->assertTrue($story->isPublished());
        $this->assertSame('ipo', $story->category);
        $this->assertSame('2026-08-15', $story->published_at->toDateString());
        $this->assertCount(3, $story->watch_items);
        $this->assertSame('NSE India: SEBI no-objection granted', $story->callout);
        $this->assertStringContainsString('National Stock Exchange', $story->unlistedStocks()->value('UL_STOCKS_COMPNAME'));

        // Stored HTML is what the CMS's purifier would keep (it only adds
        // line breaks between block tags).
        $tight = fn (string $html) => preg_replace('/>\s+</', '><', $html);
        $this->assertSame($tight(clean($story->content, 'blog')), $tight($story->content));

        $this->get('/news/nse-ipo-sebi-noc-2026/')
            ->assertOk()
            ->assertSee('<title>NSE India Inches Closer to IPO as SEBI Grants No-Objection | StocksWitty</title>', false)
            ->assertSee('What it means for unlisted holders')
            ->assertSee('Whether the price band, when it arrives');

        $this->get('/news/')->assertSee('NSE India Inches Closer to IPO as SEBI Grants No-Objection');
    }

    public function test_sitemap_lists_the_story_once(): void
    {
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(1, substr_count($sitemap, '<loc>https://www.stockswitty.com/news/nse-ipo-sebi-noc-2026/</loc>'));
    }

    public function test_re_running_never_overwrites_an_edited_story(): void
    {
        $story = NewsArticle::where('slug', 'nse-ipo-sebi-noc-2026')->firstOrFail();
        $story->update(['title' => 'Edited in the CMS']);
        $before = NewsArticle::withTrashed()->count();

        $this->migration()->up();

        $this->assertSame($before, NewsArticle::withTrashed()->count());
        $this->assertSame('Edited in the CMS', $story->fresh()->title);
    }

    public function test_down_then_up_restores_the_story(): void
    {
        $migration = $this->migration();

        $migration->down();
        $this->assertFalse(NewsArticle::where('slug', 'nse-ipo-sebi-noc-2026')->exists());

        $migration->up();
        $story = NewsArticle::where('slug', 'nse-ipo-sebi-noc-2026')->firstOrFail();
        $this->assertSame(1, $story->unlistedStocks()->count());
    }
}
