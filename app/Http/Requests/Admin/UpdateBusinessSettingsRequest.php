<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessSettingsRequest extends FormRequest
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
            'printer_paper_width' => ['required', 'string', 'in:58mm,80mm'],
            'kitchen_printer_ip' => ['nullable', 'ip'],
            'counter_printer_ip' => ['nullable', 'ip'],
            'auto_kick_drawer' => ['required', 'boolean'],
            'auto_print_receipt' => ['required', 'boolean'],
            'kiosk_idle_timeout_seconds' => ['required', 'integer', 'min:15', 'max:300'],
            'kds_auto_dispatch' => ['required', 'boolean'],
            'table_dirty_after_checkout' => ['required', 'boolean'],
        ];
    }
}
