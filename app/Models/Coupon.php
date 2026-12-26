<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $code
 * @property int $percent
 * @property bool $active
 */
class Coupon extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'percent', 'active'];

    protected $casts = ['active' => 'boolean'];
}
