<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id',
        'order_number',
        'idempotency_key',
        'customer_id',
        'customer_name',
        'table_number',
        'pickup_token',
        'kiosk_terminal_id',
        'guest_count',
        'order_type',
        'channel',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'cogs_amount',
        'total_amount',
        'paid_amount',
        'refund_amount',
        'outstanding_amount',
        'status',
        'kitchen_status',
        'reprint_count',
        'verified_at',
        'verified_by',
        'payment_status',
        'cancellation_reason',
        'cancelled_at',
        'staff_id',
        'cash_drawer_session_id',
        'service_charge',
        'approved_by',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'tax_amount' => 'integer',
            'service_charge' => 'integer',
            'cogs_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'refund_amount' => 'integer',
            'outstanding_amount' => 'integer',
            'guest_count' => 'integer',
            'reprint_count' => 'integer',
            'cancelled_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function kdsTickets(): HasMany
    {
        return $this->hasMany(KdsTicket::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function cashDrawerSession(): BelongsTo
    {
        return $this->belongsTo(CashDrawerSession::class, 'cash_drawer_session_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function incrementReprintCount(): int
    {
        $this->increment('reprint_count');

        return $this->reprint_count;
    }
}
