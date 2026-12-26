<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $email
 * @property int $subtotal_cents
 * @property int $discount_cents
 * @property int $total_cents
 * @property Carbon $created_at
 * @property Collection<int, OrderItem> $items
 */
class Order extends Model
{
    protected $fillable = ['email', 'subtotal_cents', 'discount_cents', 'total_cents'];

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
