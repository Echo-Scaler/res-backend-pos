<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLedger extends Model
{
    public $timestamps = false;

    protected $table = 'inventory_ledger';

    protected $fillable = [
        'idempotency_key',
        'restaurant_id',
        'inventory_item_id',
        'movement_type',
        'qty_delta',
        'balance_after',
        'reference_type',
        'reference_id',
        'actor_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'qty_delta' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'created_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
