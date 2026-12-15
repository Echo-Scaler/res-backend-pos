<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'tier' => $this->tier,
            'points_balance' => (int) $this->points_balance,
            'total_spent' => (int) $this->total_spent,
            'total_spent_formatted' => number_format($this->total_spent, 0).' MMK',
            'visit_count' => (int) $this->visit_count,
            'last_visit_at' => $this->last_visit_at?->toIso8601String(),
            'notes' => $this->notes,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
