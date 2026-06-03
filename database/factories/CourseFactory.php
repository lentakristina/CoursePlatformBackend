<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CourseFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->randomElement([
            'Full-Stack Web Development dengan Next.js 14',
            'UI/UX Design: Dari Konsep ke Prototipe',
            'Machine Learning untuk Pemula',
            'Digital Marketing & Growth Hacking',
            'Laravel 11 API Development Masterclass',
            'Business Strategy & Entrepreneurship',
            'React Native Mobile Development',
            'Data Visualization dengan Python',
            'Graphic Design Profesional dengan Canva',
            'Python untuk Data Science Lanjutan',
            'Vue.js 3 dari Nol hingga Mahir',
            'SEO & Content Marketing Terpadu',
            'Financial Planning untuk Milenial',
            'Adobe Photoshop Masterclass',
            'Node.js Backend Development',
        ]);

        $price = fake()->randomElement([0, 199000, 299000, 349000, 399000, 449000, 499000, 549000]);

        return [
            'user_id'        => User::where('role', 'admin')->inRandomOrder()->first()?->id ?? 1,
            'category_id'    => Category::inRandomOrder()->first()?->id ?? 1,
            'title'          => $title,
            'slug'           => Str::slug($title) . '-' . Str::random(4),
            'description'    => fake()->paragraphs(3, true),
            'thumbnail'      => null,
            'color'          => fake()->randomElement([
                'from-[#4A5759] to-[#2D2E2E]',
                'from-[#B0C4B1] to-[#4A5759]',
                'from-[#EDAFB8] to-[#BCABAE]',
                'from-[#F7E1D7] to-[#EDAFB8]',
                'from-[#2D2E2E] to-[#4A5759]',
                'from-[#716969] to-[#2D2E2E]',
            ]),
            'level'          => fake()->randomElement(['Pemula', 'Menengah', 'Lanjutan', 'Semua Level']),
            'language'       => 'Bahasa Indonesia',
            'is_free'        => $price === 0,
            'price'          => $price,
            'original_price' => $price > 0 ? $price + fake()->randomElement([100000, 200000, 300000]) : 0,
            'status'         => fake()->randomElement(['published', 'published', 'published', 'draft']),
            'what_you_learn' => [
                'Memahami konsep dasar',
                'Implementasi project nyata',
                'Best practices industri',
                'Deploy ke production',
            ],
            'requirements'   => [
                'Pemahaman dasar komputer',
                'Koneksi internet stabil',
            ],
            'tags'           => [],
            'total_students' => fake()->numberBetween(0, 5000),
            'rating'         => fake()->randomFloat(1, 4.0, 5.0),
            'rating_count'   => fake()->numberBetween(0, 500),
        ];
    }

    public function free(): static
    {
        return $this->state(fn() => [
            'is_free' => true,
            'price'   => 0,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn() => ['status' => 'published']);
    }
}