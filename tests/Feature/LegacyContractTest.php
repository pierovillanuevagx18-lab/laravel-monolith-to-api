<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Written before touching the old code. The same tests run against the old and the new
 * implementation, so old clients cannot notice the change.
 */
class LegacyContractTest extends TestCase
{
    /** @return array<string, array{bool}> */
    public static function implementations(): array
    {
        return ['old code' => [false], 'new code' => [true]];
    }

    /** @param  array<string, mixed>  $data */
    private function save(bool $useNewCode, array $data): TestResponse
    {
        config(['orders.use_new_code' => $useNewCode]);

        return $this->post('/save_order', $data + ['email' => 'ana@example.com']);
    }

    #[DataProvider('implementations')]
    public function test_it_saves_an_order(bool $new): void
    {
        $this->save($new, ['items' => [
            ['id' => $this->mug->id, 'qty' => '2'],
            ['id' => $this->pen->id, 'qty' => '1'],
        ]])->assertOk()->assertExactJson(['ok' => 1, 'id' => Order::query()->sole()->id, 'total' => '42.40']);

        $this->assertSame([8, 2], [$this->stock($this->mug), $this->stock($this->pen)]);
        $this->assertDatabaseCount('order_items', 2);
    }

    #[DataProvider('implementations')]
    public function test_half_a_cent_of_discount_rounds_up(bool $new): void
    {
        // 10% of 19.95 is 1.995
        $this->save($new, ['coupon' => 'TEN', 'items' => [['id' => $this->mug->id, 'qty' => 1]]])
            ->assertJson(['ok' => 1, 'total' => '17.95']);
        $this->assertDatabaseHas('orders', ['discount_cents' => 200]);
    }

    /** @return array<string, array{bool, array<string, mixed>, string}> */
    public static function rejections(): array
    {
        $cases = [
            'no email' => [['email' => '', 'items' => [['id' => 1, 'qty' => 1]]], 'Email is required'],
            'no items' => [['items' => []], 'Cart is empty'],
            'zero quantity' => [['items' => [['id' => 1, 'qty' => 0]]], 'Invalid quantity'],
            'unknown product' => [['items' => [['id' => 999999, 'qty' => 1]]], 'Product not found'],
        ];
        $all = [];
        foreach ($cases as $name => [$data, $error]) {
            $all["{$name}, old code"] = [false, $data, $error];
            $all["{$name}, new code"] = [true, $data, $error];
        }

        return $all;
    }

    /** @param  array<string, mixed>  $data */
    #[DataProvider('rejections')]
    public function test_errors_keep_their_text_and_their_200(bool $new, array $data, string $error): void
    {
        $this->save($new, $data)->assertOk()->assertExactJson(['ok' => 0, 'error' => $error]);
        $this->assertDatabaseCount('orders', 0);
    }

    #[DataProvider('implementations')]
    public function test_stock_and_coupon_errors(bool $new): void
    {
        $this->save($new, ['items' => [['id' => $this->pen->id, 'qty' => 4]]])
            ->assertExactJson(['ok' => 0, 'error' => 'Not enough stock for Pen']);
        $this->save($new, ['coupon' => 'OLD', 'items' => [['id' => $this->pen->id, 'qty' => 1]]])
            ->assertExactJson(['ok' => 0, 'error' => 'Invalid coupon']);
    }

    /** The one intended difference: the old code took stock for orders it then rejected. */
    #[DataProvider('implementations')]
    public function test_a_rejected_order_and_its_stock(bool $new): void
    {
        $this->save($new, ['items' => [
            ['id' => $this->mug->id, 'qty' => 2],
            ['id' => $this->pen->id, 'qty' => 4],
        ]])->assertJson(['ok' => 0]);

        $this->assertSame($new ? 10 : 8, $this->stock($this->mug));
    }
}
