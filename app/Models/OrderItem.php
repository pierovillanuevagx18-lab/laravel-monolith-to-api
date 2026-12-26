<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $product_id
 * @property int $quantity
 * @property int $price_cents
 */
class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'quantity', 'price_cents'];
}
