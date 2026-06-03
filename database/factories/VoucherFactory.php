<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class VoucherFactory extends Factory
{
    public function definition(): array
    {
        $type  = fake()->randomElement(['percent', 'fixed']);
        $value = $type === 'percent'
            ? fake()->randomElement([10, 20, 30, 50, 70])
            : fake()->randomElement([50000, 100000, 150000, 200000]);

        return [
            'code'         => strtoupper(fake()->unique()->bothify('????##')),
            'description'  => fake()->sentence(6),
            'type'         => $type,
            'value'        => $value,
            'min_purchase' => fake()->randomElement([0, 100000, 200000]),
            'max_discount' => $type === 'percent' ? fake()->randomElement([100000, 200000, 300000]) : null,
            'quota'        => fake()->numberBetween(10, 500),
            'used'         => 0,
            'is_active'    => true,
            'start_date'   => now(),
            'end_date'     => now()->addMonths(fake()->numberBetween(1, 6)),
        ];
    }
}