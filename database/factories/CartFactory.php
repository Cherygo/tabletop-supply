<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CartFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'guest_token' => null];
    }

    public function guest(string $token): static
    {
        return $this->state(fn () => ['user_id' => null, 'guest_token' => hash('sha256', $token)]);
    }
}
