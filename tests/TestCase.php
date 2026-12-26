<?php

namespace Tests;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected Product $mug;

    protected Product $pen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mug = Product::query()->create(['name' => 'Mug', 'price_cents' => 1995, 'stock' => 10]);
        $this->pen = Product::query()->create(['name' => 'Pen', 'price_cents' => 250, 'stock' => 3]);
        Coupon::query()->create(['code' => 'TEN', 'percent' => 10, 'active' => true]);
        Coupon::query()->create(['code' => 'OLD', 'percent' => 50, 'active' => false]);
    }

    protected function stock(Product $product): int
    {
        return $product->refresh()->stock;
    }
}
