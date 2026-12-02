<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim($this->faker->sentence(random_int(4, 9)), '.');
        $publishedAt = $this->faker->dateTimeBetween('-1 year', '-1 day');

        return [
            'user_id' => User::factory(),
            'title' => Str::limit($title, 200, ''),
            'slug' => null, // Досоздаётся в afterCreating() — нужен уникальный.
            'excerpt' => $this->faker->sentence(18),
            'cover' => null,
            'content' => $this->faker->paragraphs(4, true),
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => $publishedAt,
            'count_view' => $this->faker->numberBetween(0, 3000),
        ];
    }

    /**
     * Черновик: не опубликован.
     */
    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
        ]);
    }

    /**
     * Слаг строится из заголовка после создания, с учётом занятых значений.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Post $post) {
            if (blank($post->slug)) {
                $post->slug = Str::slug($post->title) . '-' . $this->faker->unique()->numberBetween(1000, 999999);
            }
        });
    }
}
