<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_profile_id',
    'material_category_id',
    'title',
    'description',
    'material_name',
    'material_properties',
    'quantity',
    'unit',
    'condition',
    'price_per_unit',
    'currency',
    'exchange_allowed',
    'minimum_order_quantity',
    'city',
    'country_code',
    'address',
    'latitude',
    'longitude',
    'available_from',
    'available_until',
    'status',
    'embedding',
    'embedding_model',
    'embedding_content_hash',
    'embedded_at',
])]
#[Hidden(['embedding', 'embedding_content_hash'])]
class MaterialListing extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'material_properties' => 'array',
            'quantity' => 'decimal:3',
            'price_per_unit' => 'decimal:2',
            'exchange_allowed' => 'boolean',
            'minimum_order_quantity' => 'decimal:3',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'available_from' => 'date',
            'available_until' => 'date',
            'embedding' => AsVector::class,
            'embedded_at' => 'datetime',
        ];
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function materialCategory(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class);
    }

    public function materialMatches(): HasMany
    {
        return $this->hasMany(MaterialMatch::class);
    }
}
