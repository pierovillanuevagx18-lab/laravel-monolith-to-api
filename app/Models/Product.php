<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property int $price_cents
 * @property int $stock
 */
class Product extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'price_cents', 'stock'];
}
