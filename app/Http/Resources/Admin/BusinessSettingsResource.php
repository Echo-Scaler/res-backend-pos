<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'printer_paper_width' => $this->printer_paper_width ?: '80mm',
            'kitchen_printer_ip' => $this->kitchen_printer_ip,
            'counter_printer_ip' => $this->counter_printer_ip,
            'auto_kick_drawer' => (bool) $this->auto_kick_drawer,
            'auto_print_receipt' => (bool) $this->auto_print_receipt,
            'kiosk_idle_timeout_seconds' => (int) ($this->kiosk_idle_timeout_seconds ?? 45),
            'kds_auto_dispatch' => (bool) ($this->kds_auto_dispatch ?? true),
            'table_dirty_after_checkout' => (bool) ($this->table_dirty_after_checkout ?? false),
        ];
    }
}
