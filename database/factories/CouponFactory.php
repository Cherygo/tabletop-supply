<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CouponFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => strtoupper(fake()->unique()->bothify('DEMO-????-####')), 'percentage' => 10, 'minimum_subtotal_minor' => 0, 'expires_at' => now()->addDay(), 'is_active' => true];
    }
}
