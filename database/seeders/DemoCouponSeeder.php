<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class DemoCouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::firstOrCreate(['code' => 'NEXT10'], ['percentage' => 10, 'minimum_subtotal_minor' => 3000, 'expires_at' => null, 'is_active' => true]);
    }
}
