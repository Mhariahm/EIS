<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\NewsCategory;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => NewsCategory::factory(),
            'type' => PostType::News,
            'slug' => fake()->unique()->slug(4),
            'title' => ['en' => fake()->sentence(5)],
            'excerpt' => ['en' => fake()->sentence(12)],
            'body' => ['en' => '<p>'.fake()->paragraph().'</p>'],
            'status' => PostStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => PostStatus::Published, 'published_at' => now()->subDay()]);
    }

    public function scheduled(): static
    {
        return $this->state(['status' => PostStatus::Published, 'published_at' => now()->addDay()]);
    }
}
