<?php

namespace Tests\Feature;

use App\Helpers\Privilege;
use App\Models\NewsArticle;
use App\Models\NewsSlugRedirect;
use App\Models\UnlistedStock;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Admin news CMS: who gets in, what gets stored, the edit lock and slugs.
 * Uses DatabaseTransactions against the local MySQL DB — never RefreshDatabase.
 */
class NewsAdminTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetPrivilegeCache();
    }

    /** Privilege::get() memoises per process; each acting user needs a fresh read. */
    private function resetPrivilegeCache(): void
    {
        (new \ReflectionProperty(Privilege::class, 'cache'))->setValue(null, null);
    }

    private function makeUser(array $privilege): User
    {
        return User::create([
            'name' => 'News Tester', 'email' => 'news_' . uniqid() . '@example.test',
            'phone' => '9' . random_int(100000000, 999999999), 'unlisted_user_type' => 'unlisted',
            'password' => 'secret-password', 'privilege' => $privilege,
        ]);
    }

    private function actingAsAdmin(User $user): static
    {
        $this->resetPrivilegeCache();

        return $this->withSession(['uid' => $user->uid, 'name' => $user->name, 'privilege' => $user->privilege]);
    }

    private function publishable(array $overrides = []): array
    {
        return $overrides + [
            'title'            => 'NSE India inches closer to IPO',
            'summary'          => 'What the no-objection means.',
            'content'          => '<h2>What the NOC covers</h2><p>Body text.</p>',
            'category'         => 'ipo',
            'meta_title'       => 'NSE IPO: SEBI no-objection',
            'meta_description' => 'What it means for unlisted holders.',
            'status'           => 'published',
        ];
    }

    private function makeStory(array $attrs = []): NewsArticle
    {
        return NewsArticle::create($attrs + ['title' => 'Story', 'slug' => 'story-' . uniqid()]);
    }

    public function test_only_authors_and_reviewers_get_in(): void
    {
        $this->get('/admin/news')->assertRedirect(route('login'));

        foreach ([['admin' => true], ['user_master' => true], ['unlisted' => ['unlisted_stocks' => true]]] as $priv) {
            $this->actingAsAdmin($this->makeUser($priv))->get('/admin/news')->assertForbidden();
        }

        $story = $this->makeStory();
        foreach ([['author' => true], ['reviewer' => true]] as $priv) {
            $user = $this->makeUser($priv);
            foreach (['/admin/news', '/admin/news/create', "/admin/news/{$story->id}/edit"] as $page) {
                $this->actingAsAdmin($user)->get($page)->assertOk();
            }
            $this->actingAsAdmin($user)->post("/admin/news/{$story->id}/release-lock");
        }
    }

    public function test_cms_menu_links_to_news(): void
    {
        $this->actingAsAdmin($this->makeUser(['author' => true]))->get('/admin/blog')
            ->assertOk()->assertSee(route('admin.news.index'), false);
    }

    public function test_draft_can_be_saved_half_written(): void
    {
        $author = $this->makeUser(['author' => true]);

        $this->actingAsAdmin($author)
            ->post('/admin/news', ['title' => 'Zepto round in the works', 'status' => 'draft'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $story = NewsArticle::latest('id')->firstOrFail();
        $this->assertSame('draft', $story->status);
        $this->assertSame('zepto-round-in-the-works', $story->slug);
        $this->assertNull($story->category);
        $this->assertSame($author->uid, $story->created_by);
        $this->assertNull($story->published_at);
    }

    public function test_publishing_requires_the_public_fields(): void
    {
        $this->actingAsAdmin($this->makeUser(['author' => true]))
            ->post('/admin/news', ['title' => 'Too thin', 'status' => 'published'])
            ->assertSessionHasErrors(['summary', 'content', 'category', 'meta_title', 'meta_description']);

        $this->actingAsAdmin($this->makeUser(['author' => true]))
            ->post('/admin/news', $this->publishable(['category' => 'crypto']))
            ->assertSessionHasErrors('category');
    }

    public function test_reviewer_publishes_a_full_story_and_text_is_cleaned(): void
    {
        $reviewer = $this->makeUser(['reviewer' => true]);
        $stock    = UnlistedStock::create([
            'UL_STOCKS_COMPNAME' => 'News Admin Co', 'UL_STOCKS_SLUG' => 'news-admin-co-' . uniqid(),
            'UL_STOCKS_COMPNAME_TYPE' => 'unlisted', 'UL_STOCKS_STATUS' => '1',
        ]);

        $this->actingAsAdmin($reviewer)->post('/admin/news', $this->publishable([
            'title'            => '<b>NSE</b> gets its NOC',
            'content'          => '<h2>Intro</h2><p onclick="x()">Hi</p><script>alert(1)</script>',
            'callout'          => '<i>NSE India</i>: SEBI no-objection granted',
            'byline'           => '  ',
            'watch_items_text' => "The DRHP itself\n\n<b>Regulator</b> observations\n",
            'is_featured'      => '1',
            'stock_tickers'    => [$stock->UL_STOCKS_FINCODE],
        ]))->assertSessionHasNoErrors();

        $story = NewsArticle::latest('id')->firstOrFail();
        $this->assertTrue($story->isPublished());
        $this->assertNotNull($story->published_at);
        $this->assertSame($reviewer->uid, $story->published_by);
        $this->assertSame('NSE gets its NOC', $story->title);
        $this->assertSame('ipo', $story->category);
        $this->assertTrue($story->is_featured);
        $this->assertSame('NSE India: SEBI no-objection granted', $story->callout);
        $this->assertNull($story->byline);
        $this->assertSame(['The DRHP itself', 'Regulator observations'], $story->watch_items);
        $this->assertSame([$stock->UL_STOCKS_FINCODE], $story->unlistedStocks()->pluck('unlisted_stocks.UL_STOCKS_FINCODE')->map(fn ($v) => (int) $v)->all());
        foreach (['<script', 'onclick'] as $bad) {
            $this->assertStringNotContainsString($bad, $story->content);
        }

        // The editor shows the saved story back.
        $this->actingAsAdmin($reviewer)->get("/admin/news/{$story->id}/edit")
            ->assertOk()->assertSee('News Admin Co')->assertSee('Regulator observations')->assertSee('id="slugPreview">' . $story->slug . '<', false);
    }

    public function test_faqs_are_edited_on_new_and_edit_and_shown_on_the_story(): void
    {
        $author = $this->makeUser(['author' => true]);

        // The FAQ editor is on the New Story screen…
        $this->actingAsAdmin($author)->get('/admin/news/create')
            ->assertOk()->assertSee('id="faqRows"', false)->assertSee('Add FAQ')->assertSee('id="faqRowTemplate"', false);

        // …saving a new story keeps its FAQs, blank rows dropped…
        $this->actingAsAdmin($author)->post('/admin/news', $this->publishable([
            'faqs' => [
                ['tab' => 'IPO process', 'q' => 'Does a no-objection mean the IPO is approved?', 'a' => 'No. It unblocks the next stage.'],
                ['tab' => '', 'q' => '', 'a' => ''],
            ],
        ]))->assertSessionHasNoErrors();

        $story = NewsArticle::latest('id')->firstOrFail();
        $this->assertCount(1, $story->faqs);
        $this->assertSame('IPO process', $story->faqs[0]['tab']);

        // …the Edit screen shows them back and can add more.
        $this->actingAsAdmin($author)->get("/admin/news/{$story->id}/edit")
            ->assertOk()->assertSee('id="faqRows"', false)->assertSee('Does a no-objection mean the IPO is approved?');

        $this->actingAsAdmin($author)->put("/admin/news/{$story->id}", $this->publishable([
            'faqs' => [
                ['tab' => 'IPO process', 'q' => 'Does a no-objection mean the IPO is approved?', 'a' => 'No. It unblocks the next stage.'],
                ['tab' => 'Unlisted shares', 'q' => 'Is there a lock-in?', 'a' => 'Generally, yes.'],
            ],
        ]))->assertSessionHasNoErrors();
        $this->assertCount(2, $story->fresh()->faqs);

        $this->get($story->fresh()->url())->assertOk()
            ->assertSee('Frequently asked questions')->assertSee('Is there a lock-in?')
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_watch_list_is_capped(): void
    {
        $this->actingAsAdmin($this->makeUser(['author' => true]))
            ->post('/admin/news', ['title' => 'Long list', 'status' => 'draft', 'watch_items_text' => implode("\n", range(1, 9))])
            ->assertSessionHasErrors('watch_items');
    }

    public function test_second_editor_is_locked_out_until_the_first_leaves(): void
    {
        $alice = $this->makeUser(['author' => true]);
        $bob   = $this->makeUser(['reviewer' => true]);
        $story = $this->makeStory(['title' => 'Locked', 'created_by' => $alice->uid]);

        $this->actingAsAdmin($alice)->get("/admin/news/{$story->id}/edit")->assertOk()->assertDontSee('is currently editing this story');
        $this->actingAsAdmin($bob)->get("/admin/news/{$story->id}/edit")->assertOk()->assertSee('is currently editing this story');

        $this->actingAsAdmin($bob)->put("/admin/news/{$story->id}", ['title' => 'Overwritten', 'status' => 'draft'])
            ->assertSessionHas('lock_error');
        $this->actingAsAdmin($bob)->postJson("/admin/news/{$story->id}/publish-toggle")->assertStatus(423);
        $this->actingAsAdmin($bob)->deleteJson("/admin/news/{$story->id}")->assertStatus(423);
        $this->assertSame('Locked', $story->fresh()->title);
        $this->assertFalse($story->fresh()->trashed());

        $this->actingAsAdmin($alice)->post("/admin/news/{$story->id}/release-lock");
        $this->actingAsAdmin($bob)->get("/admin/news/{$story->id}/edit")->assertDontSee('is currently editing this story');
    }

    public function test_changing_the_slug_keeps_a_redirect_and_taken_slugs_are_refused(): void
    {
        $user = $this->makeUser(['author' => true]);
        $this->actingAsAdmin($user)->post('/admin/news', $this->publishable(['slug' => 'nse-noc-first-take']));
        $story = NewsArticle::latest('id')->firstOrFail();
        $this->assertSame('nse-noc-first-take', $story->slug);

        $this->actingAsAdmin($user)->put("/admin/news/{$story->id}", $this->publishable(['slug' => 'NSE NOC: Explained!']))
            ->assertSessionHasNoErrors();
        $this->assertSame('nse-noc-explained', $story->fresh()->slug);
        $this->assertSame($story->id, NewsSlugRedirect::where('old_slug', 'nse-noc-first-take')->value('news_article_id'));

        // Neither the live slug nor the retired one can be taken by another story.
        foreach (['nse-noc-explained', 'nse-noc-first-take'] as $slug) {
            $this->actingAsAdmin($user)->post('/admin/news', ['title' => 'Copycat', 'slug' => $slug, 'status' => 'draft'])
                ->assertSessionHasErrors('slug');
        }
        $this->assertSame(0, NewsArticle::where('title', 'Copycat')->count());
    }

    public function test_list_filters_and_publish_button(): void
    {
        $user  = $this->makeUser(['author' => true]);
        $ipo   = $this->makeStory(['title' => 'IPO story ' . uniqid(), 'category' => 'ipo']);
        $mf    = $this->makeStory(['title' => 'MF story ' . uniqid(), 'category' => 'mutual-funds']);

        $this->actingAsAdmin($user)->get('/admin/news?category=ipo')
            ->assertOk()->assertSee($ipo->title)->assertDontSee($mf->title);

        // An unknown category is ignored rather than erroring.
        $this->actingAsAdmin($user)->get('/admin/news?category=nope')->assertOk()->assertSee($mf->title);

        // The list's Publish button refuses a story that isn't ready.
        $this->actingAsAdmin($user)->postJson("/admin/news/{$ipo->id}/publish-toggle")
            ->assertStatus(422)->assertJsonPath('success', false);
        $this->assertFalse($ipo->fresh()->isPublished());
    }

    public function test_trash_restore_and_force_delete(): void
    {
        $user  = $this->makeUser(['reviewer' => true]);
        $story = $this->makeStory();

        $this->actingAsAdmin($user)->deleteJson("/admin/news/{$story->id}")->assertOk();
        $this->assertTrue(NewsArticle::withTrashed()->find($story->id)->trashed());
        $this->actingAsAdmin($user)->get('/admin/news?status=trash')->assertOk()->assertSee('Restore');

        $this->actingAsAdmin($user)->postJson("/admin/news/{$story->id}/restore")->assertOk();
        $this->assertFalse($story->fresh()->trashed());

        $this->actingAsAdmin($user)->deleteJson("/admin/news/{$story->id}");
        $this->actingAsAdmin($user)->deleteJson("/admin/news/{$story->id}/force")->assertOk();
        $this->assertNull(NewsArticle::withTrashed()->find($story->id));
    }
}
