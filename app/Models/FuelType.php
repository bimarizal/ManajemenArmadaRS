<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'default_price_per_liter',
        'min_reasonable_price',
        'max_reasonable_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_price_per_liter' => 'decimal:2',
            'min_reasonable_price' => 'decimal:2',
            'max_reasonable_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
