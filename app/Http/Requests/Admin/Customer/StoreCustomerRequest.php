<?php

namespace App\Http\Requests\Admin\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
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
        $restaurantId = $this->user()?->restaurant_id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                'max:32',
                Rule::unique('customers', 'phone')->where('restaurant_id', $restaurantId),
            ],
            'email' => ['nullable', 'email', 'max:120'],
            'tier' => ['required', 'string', 'in:STANDARD,VIP'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
