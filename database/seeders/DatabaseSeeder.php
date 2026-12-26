<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Product::query()->create(['name' => 'Mug', 'price_cents' => 1995, 'stock' => 10]);
        Product::query()->create(['name' => 'Pen', 'price_cents' => 250, 'stock' => 3]);
        Coupon::query()->create(['code' => 'WELCOME10', 'percent' => 10, 'active' => true]);
    }
}
