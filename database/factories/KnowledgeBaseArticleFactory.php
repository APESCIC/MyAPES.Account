<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;

/**
 * @extends Factory<KnowledgeBaseArticle>
 */
class KnowledgeBaseArticleFactory extends Factory
{
    protected $model = KnowledgeBaseArticle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'knowledge_base_category_id' => KnowledgeBaseCategory::factory(),
            'title' => fake()->unique()->sentence(4),
            'summary' => fake()->sentence(8),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'keywords' => null,
            'service' => 'apes-cic',
            'status' => KnowledgeBaseArticle::STATUS_DRAFT,
            'sort_order' => 0,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => KnowledgeBaseArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => KnowledgeBaseArticle::STATUS_ARCHIVED,
        ]);
    }
}
