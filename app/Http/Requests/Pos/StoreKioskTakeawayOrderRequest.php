<?php

namespace App\Http\Requests\Pos;

use Illuminate\Foundation\Http\FormRequest;

class StoreKioskTakeawayOrderRequest extends FormRequest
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
            'idempotency_key' => ['required', 'string', 'max:64'],
            'kiosk_terminal_id' => ['nullable', 'string', 'max:64'],
            'payment_method' => ['required', 'string', 'in:KBZPAY,WAVEPAY,AYAPAY,CBPAY,MMQR,CARD,CASH_COUNTER'],
            'reference_no' => ['nullable', 'string', 'max:128'],
            'attendant_pin' => ['nullable', 'string', 'max:10'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.special_notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
