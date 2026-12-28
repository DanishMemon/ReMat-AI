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
    'required_properties',
    'quantity',
    'unit',
    'max_price_per_unit',
    'currency',
    'acceptable_conditions',
    'exchange_accepted',
    'city',
    'country_code',
    'maximum_distance_km',
    'needed_by',
    'status',
    'embedding',
    'embedding_model',
    'embedding_content_hash',
    'embedded_at',
])]
#[Hidden(['embedding', 'embedding_content_hash'])]
class MaterialRequirement extends Model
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
            'required_properties' => 'array',
            'quantity' => 'decimal:3',
            'max_price_per_unit' => 'decimal:2',
            'acceptable_conditions' => 'array',
            'exchange_accepted' => 'boolean',
            'maximum_distance_km' => 'decimal:2',
            'needed_by' => 'date',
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
