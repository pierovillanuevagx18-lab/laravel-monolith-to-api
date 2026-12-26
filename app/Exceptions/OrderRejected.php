<?php

namespace App\Exceptions;

use DomainException;

/** A rule of the business said no. The message is safe to show to the client. */
class OrderRejected extends DomainException
{
    public static function unknownProduct(): self
    {
        return new self('Product not found');
    }

    public static function noStock(string $product): self
    {
        return new self("Not enough stock for {$product}");
    }

    public static function invalidCoupon(): self
    {
        return new self('Invalid coupon');
    }
}
