<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_base_article_stats', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->foreignId('knowledge_base_article_id')
                ->constrained('knowledge_base_articles', indexName: 'kb_stats_article_fk')
                ->cascadeOnDelete();
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('helpful_yes')->default(0);
            $table->unsignedInteger('helpful_no')->default(0);
            $table->timestamps();

            $table->unique(['knowledge_base_article_id', 'date'], 'kb_stats_article_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_base_article_stats');
    }
};