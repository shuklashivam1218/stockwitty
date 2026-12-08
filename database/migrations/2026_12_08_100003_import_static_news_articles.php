<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Moves the hand-written NSE story (sw/news/nse-ipo-sebi-noc-2026.blade.php)
 * into news_articles, published at the same URL and date, so it is editable
 * from the admin. Data comes from database/data/news_articles_2026_12.json.
 * A migration, not a seeder, because deploy.sh only runs `migrate`.
 *
 * The placeholder cards the old hub listed had no story behind them and are
 * not imported. Plain query builder on purpose: the NewsArticle model will
 * keep changing, this migration must not.
 */
return new class extends Migration
{
    private const DATA_FILE = 'data/news_articles_2026_12.json';

    public function up(): void
    {
        foreach ($this->stories() as $s) {
            // Idempotent: never touch a slug that already exists (re-run, or written in the CMS since).
            if (DB::table('news_articles')->where('slug', $s['slug'])->exists()) {
                continue;
            }

            $publishedAt = Carbon::parse($s['published_at'])->setTimezone(config('app.timezone'));

            $id = DB::table('news_articles')->insertGetId([
                'category'         => $s['category'],
                'title'            => $s['title'],
                'slug'             => $s['slug'],
                'summary'          => $s['summary'],
                'intro'            => $s['intro'],
                'content'          => $s['content'],
                'hero_icon'        => $s['hero_icon'],
                'callout'          => $s['callout'],
                'watch_items'      => json_encode($s['watch_items'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'meta_title'       => $s['meta_title'],
                'meta_description' => $s['meta_description'],
                'status'           => 'published',
                'is_featured'      => false,
                'reading_minutes'  => max(1, (int) ceil(str_word_count(strip_tags($s['intro'] . ' ' . $s['content'])) / 200)),
                'published_at'     => $publishedAt,
                'created_at'       => $publishedAt,
                'updated_at'       => now(),
            ]);

            // The stock's slug differs between environments, so it is found by
            // name. Not found: the story is imported without the link, which an
            // editor can add from the admin.
            $fincode = DB::table('unlisted_stocks')
                ->where('UL_STOCKS_COMPNAME', 'like', $s['stock_name_like'])
                ->orderByDesc('UL_STOCKS_STATUS')
                ->value('UL_STOCKS_FINCODE');

            if ($fincode) {
                DB::table('news_article_unlisted_stock')->insert(['news_article_id' => $id, 'ul_stocks_fincode' => $fincode]);
            }
        }
    }

    public function down(): void
    {
        DB::table('news_articles')->whereIn('slug', array_column($this->stories(), 'slug'))->delete();
    }

    private function stories(): array
    {
        return json_decode(file_get_contents(database_path(self::DATA_FILE)), true, 512, JSON_THROW_ON_ERROR);
    }
};
