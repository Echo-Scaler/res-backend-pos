<?php

namespace App\Http\Requests\Pos;

use Illuminate\Foundation\Http\FormRequest;

class VoidKioskOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'attendant_pin' => ['required', 'string', 'max:10'],
            'void_reason' => ['required', 'string', 'max:255'],
        ];
    }
}
