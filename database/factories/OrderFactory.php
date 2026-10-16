<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'number' => 'TS-'.Str::upper(Str::random(12)), 'checkout_key' => Str::uuid(), 'status' => 'placed', 'currency' => 'EUR', 'subtotal_minor' => 2400, 'shipping_minor' => 500, 'total_minor' => 2900, 'contact_email' => 'alex@example.test', 'address_snapshot' => ['full_name' => 'Alex Example', 'address_line_1' => '12 Demo Street', 'address_line_2' => null, 'city' => 'Sofia', 'postal_code' => '1000', 'country' => 'BG', 'phone' => null]];
    }
}
