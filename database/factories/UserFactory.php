<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'password'          => 'Password123',
            'avatar'            => null,
            'phone'             => '08' . fake()->numerify('#########'),
            'bio'               => fake()->sentence(10),
            'location'          => fake()->randomElement([
                'Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta',
                'Medan', 'Semarang', 'Bali', 'Makassar',
            ]),
            'role'              => 'student',
            'status'            => 'active',
            'email_verified_at' => now(),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn() => ['role' => 'admin']);
    }

    public function blocked(): static
    {
        return $this->state(fn() => ['status' => 'blocked']);
    }
}