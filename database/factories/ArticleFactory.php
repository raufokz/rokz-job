<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** Local and test data only: never seeded in production. @extends Factory<Article> */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim($this->faker->unique()->sentence(6), '.');

        return [
            'article_category_id' => ArticleCategory::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => $this->faker->sentence(20),
            'body' => '<p>'.implode('</p><p>', $this->faker->paragraphs(8)).'</p>',
            'status' => ArticleStatus::DRAFT,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => ArticleStatus::PUBLISHED, 'published_at' => now()->subDay()]);
    }
}
