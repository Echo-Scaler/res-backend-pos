<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KdsTicket extends Model
{
    protected $fillable = [
        'restaurant_id',
        'order_id',
        'station',
        'status',
        'round_number',
        'items_snapshot',
        'fired_at',
        'bumped_at',
        'bumped_by',
    ];

    protected function casts(): array
    {
        return [
            'round_number' => 'integer',
            'items_snapshot' => 'array',
            'fired_at' => 'datetime',
            'bumped_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function bumper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bumped_by');
    }
}
