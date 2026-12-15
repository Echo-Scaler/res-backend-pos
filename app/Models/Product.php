<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id',
        'category_id',
        'name',
        'code',
        'description',
        'price',
        'cost_price',
        'image_url',
        'is_available',
        'is_age_restricted',
        'track_inventory',
        'kds_station',
        'preparation_time',
    ];

    protected $casts = [
        'price' => 'integer',
        'cost_price' => 'integer',
        'is_available' => 'boolean',
        'is_age_restricted' => 'boolean',
        'track_inventory' => 'boolean',
        'preparation_time' => 'integer',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }
}
