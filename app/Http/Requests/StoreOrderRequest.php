<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'coupon' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer:strict', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer:strict', 'min:1', 'max:1000'],
        ];
    }
}
