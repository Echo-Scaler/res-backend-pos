<?php

namespace App\Http\Requests\Pos;

use Illuminate\Foundation\Http\FormRequest;

class SettleKioskOrderRequest extends FormRequest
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
            'payment_method' => ['required', 'string', 'in:KBZPAY,WAVEPAY,AYAPAY,CBPAY,MMQR,CARD,CASH_COUNTER'],
            'kiosk_terminal_id' => ['nullable', 'string', 'max:64'],
            'reference_no' => ['nullable', 'string', 'max:128'],
            'gateway_txn_id' => ['nullable', 'string', 'max:128'],
            'masked_pan_last4' => ['nullable', 'string', 'size:4'],
        ];
    }
}
