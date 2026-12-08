<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The unlisted stocks a news story is about (the "Related" box on the story). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_article_unlisted_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->unsignedBigInteger('ul_stocks_fincode');
            $table->foreign('ul_stocks_fincode', 'naus_fincode_fk')
                ->references('UL_STOCKS_FINCODE')->on('unlisted_stocks')->cascadeOnDelete();
            $table->unique(['news_article_id', 'ul_stocks_fincode'], 'naus_article_fincode_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_article_unlisted_stock');
    }
};
