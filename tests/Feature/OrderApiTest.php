<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Models\OrderItem;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    public function test_it_creates_and_returns_an_order(): void
    {
        $response = $this->postJson('/api/v1/orders', [
            'email' => 'ana@example.com',
            'coupon' => 'TEN',
            'items' => [['product_id' => $this->mug->id, 'quantity' => 2]],
        ]);

        $response->assertCreated()->assertJsonPath('data.subtotal_cents', 3990)
            ->assertJsonPath('data.discount_cents', 399)
            ->assertJsonPath('data.total_cents', 3591)
            ->assertJsonPath('data.items.0.quantity', 2);
        $this->getJson($response->headers->get('Location'))->assertOk()
            ->assertJsonPath('data', $response->json('data'));
    }

    public function test_a_business_rule_answers_422_and_takes_no_stock(): void
    {
        $this->postJson('/api/v1/orders', [
            'email' => 'ana@example.com',
            'items' => [
                ['product_id' => $this->mug->id, 'quantity' => 1],
                ['product_id' => $this->pen->id, 'quantity' => 4],
            ],
        ])->assertUnprocessable()->assertExactJson(['message' => 'Not enough stock for Pen']);

        $this->assertSame(10, $this->stock($this->mug));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidRequests(): array
    {
        $item = ['product_id' => 1, 'quantity' => 1];

        return [
            'bad email' => [['email' => 'ana', 'items' => [$item]], 'email'],
            'no items' => [['email' => 'a@example.com', 'items' => []], 'items'],
            'zero' => [['email' => 'a@example.com', 'items' => [['quantity' => 0] + $item]], 'items.0.quantity'],
            'fraction' => [['email' => 'a@example.com', 'items' => [['quantity' => 1.5] + $item]], 'items.0.quantity'],
            'repeated' => [['email' => 'a@example.com', 'items' => [$item, $item]], 'items.0.product_id'],
        ];
    }

    /** @param  array<string, mixed>  $body */
    #[DataProvider('invalidRequests')]
    public function test_invalid_requests_name_the_field(array $body, string $field): void
    {
        $this->postJson('/api/v1/orders', $body)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_an_unknown_order_is_a_json_404(): void
    {
        $this->get('/api/v1/orders/999')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_a_crash_halfway_saves_nothing(): void
    {
        OrderItem::creating(fn () => throw new RuntimeException('crash'));

        try {
            app(CreateOrder::class)->handle('ana@example.com', [
                ['product_id' => $this->mug->id, 'quantity' => 1],
            ]);
            $this->fail('It should have crashed');
        } catch (RuntimeException) {
            // Expected
        } finally {
            OrderItem::flushEventListeners();
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $this->stock($this->mug));
    }
}
