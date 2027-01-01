<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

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
    'featured_image_path',
    'gallery_images',
    'embedding',
    'embedding_model',
    'embedding_content_hash',
    'embedded_at',
    'extracted_constraints',
    'extraction_status',
    'extraction_content_hash',
    'extracted_at',
])]
#[Hidden(['embedding', 'embedding_content_hash', 'extracted_constraints', 'extraction_status', 'extraction_content_hash', 'extracted_at'])]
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
            'extracted_constraints' => 'array',
            'extracted_at' => 'datetime',
            'gallery_images' => 'array',
        ];
    }

    protected $appends = [
        'featured_image_url',
        'gallery_image_urls',
    ];

    protected function featuredImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->featured_image_path
            ? Storage::disk('public')->url($this->featured_image_path)
            : null);
    }

    protected function galleryImageUrls(): Attribute
    {
        return Attribute::get(fn () => collect($this->gallery_images ?? [])
            ->map(fn (string $path) => [
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
            ])
            ->values()
            ->all());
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
