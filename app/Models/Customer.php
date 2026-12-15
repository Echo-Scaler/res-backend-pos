<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id',
        'name',
        'phone',
        'email',
        'tier',
        'points_balance',
        'total_spent',
        'visit_count',
        'last_visit_at',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'points_balance' => 'integer',
            'total_spent' => 'integer',
            'visit_count' => 'integer',
            'last_visit_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function pointLedgers(): HasMany
    {
        return $this->hasMany(CustomerPointLedger::class);
    }
}
