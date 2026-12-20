<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'category_id' => fn (): int => Category::query()->where('is_default', true)->value('id'),
            'title' => $title,
            'alias' => Str::slug($title),
            'content' => '<p>'.fake()->paragraph().'</p>',
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => ArticleStatus::Published]);
    }

    public function featured(): static
    {
        return $this->state(['featured' => true]);
    }
}
