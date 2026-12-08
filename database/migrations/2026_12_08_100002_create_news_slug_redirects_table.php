<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every slug a story used to have, so /news/{old-slug}/ can 301 to the
     * current URL instead of 404ing links and search results.
     */
    public function up(): void
    {
        Schema::create('news_slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_slug')->unique();
            $table->foreignId('news_article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_slug_redirects');
    }
};
