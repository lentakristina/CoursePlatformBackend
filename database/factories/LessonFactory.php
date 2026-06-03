<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title'           => fake()->sentence(5),
            'description'     => fake()->paragraph(),
            'video_url'       => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'duration'        => fake()->numberBetween(5, 45),
            'order'           => 1,
            'section_title'   => fake()->randomElement([
                'Pengenalan', 'Dasar-Dasar', 'Intermediate',
                'Advanced', 'Project', 'Deployment',
            ]),
            'section_order'   => 1,
            'is_free_preview' => false,
            'attachments'     => null,
        ];
    }

    public function freePreview(): static
    {
        return $this->state(fn() => ['is_free_preview' => true]);
    }
}