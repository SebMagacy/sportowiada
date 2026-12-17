<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->numerify('Kategoria ########');

        return [
            'name' => $name,
            'alias' => Str::slug($name),
        ];
    }

    public function childOf(Category $parent): static
    {
        return $this->state(['parent_id' => $parent->getKey()]);
    }
}
