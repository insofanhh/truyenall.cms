<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'slug' => $this->faker->slug(),
            'description' => $this->faker->text(),
            'meta' => [
                'title' => $this->faker->title(),
                'description' => $this->faker->text(),
                'keywords' => $this->faker->text(),
                'image' => $this->faker->imageUrl(),
            ]
        ];
    }
}
