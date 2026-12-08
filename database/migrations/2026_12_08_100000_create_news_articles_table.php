<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * News stories, written in the CMS like blog posts and served at
 * /news/{slug}/. The blog-shaped columns mirror blog_posts; category,
 * callout, watch_items and byline are what only news has.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->nullable();   // a key of config('news.categories')

            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();          // card excerpt on /news/
            $table->text('intro')->nullable();
            $table->longText('content')->nullable();      // HTML from TinyMCE, stored after clean()

            $table->string('featured_image')->nullable();
            $table->string('featured_image_alt')->nullable();
            $table->string('hero_icon', 40)->nullable();

            $table->json('chips')->nullable();
            $table->json('takeaways')->nullable();
            $table->json('faqs')->nullable();             // [{tab, q, a}]
            $table->json('sources')->nullable();          // [{label, href}]
            $table->json('video')->nullable();            // {youtube_id, caption}
            $table->json('related_post_ids')->nullable(); // blog post ids

            $table->string('callout')->nullable();        // one line on the top-story panel
            $table->json('watch_items')->nullable();      // "What we'd wait to confirm"
            $table->string('byline', 100)->nullable();    // null -> config('news.default_byline')

            $table->string('lead_heading')->nullable();
            $table->text('lead_subtext')->nullable();

            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('meta_keywords', 500)->nullable();

            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('reading_minutes')->default(1);
            $table->timestamp('published_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users', 'uid')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users', 'uid')->nullOnDelete();
            $table->foreignId('locked_by')->nullable()->constrained('users', 'uid')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['category', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_articles');
    }
};
