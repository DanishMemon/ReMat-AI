<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'material_listing_id',
    'material_requirement_id',
    'semantic_similarity',
    'compatibility_score',
    'location_score',
    'price_score',
    'final_score',
    'explanation',
    'status',
    'generated_at',
    'notified_at',
])]
class MaterialMatch extends Model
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
            'semantic_similarity' => 'decimal:5',
            'compatibility_score' => 'decimal:5',
            'location_score' => 'decimal:5',
            'price_score' => 'decimal:5',
            'final_score' => 'decimal:5',
            'explanation' => 'array',
            'generated_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    public function materialListing(): BelongsTo
    {
        return $this->belongsTo(MaterialListing::class);
    }

    public function materialRequirement(): BelongsTo
    {
        return $this->belongsTo(MaterialRequirement::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(MaterialMatchFeedback::class);
    }

    public function scopePresentable($query)
    {
        $minSimilarity = self::minimumSimilarity();

        return $query->where(function ($inner) use ($minSimilarity) {
            $inner->where('status', '!=', 'suggested')
                ->orWhere(function ($suggested) use ($minSimilarity) {
                    $suggested->where('status', 'suggested')
                        ->where('semantic_similarity', '>=', $minSimilarity)
                        ->whereHas(
                            'materialListing',
                            fn ($listing) => $listing->whereNotIn('status', ['completed', 'archived'])
                        )
                        ->whereHas(
                            'materialRequirement',
                            fn ($requirement) => $requirement->whereNotIn('status', ['fulfilled', 'cancelled', 'archived'])
                        );
                });
        });
    }

    public function isActionable(): bool
    {
        $this->loadMissing(['materialListing', 'materialRequirement']);

        if ($this->status !== 'suggested') {
            return in_array($this->status, ['accepted', 'rejected'], true);
        }

        if ((float) $this->semantic_similarity < self::minimumSimilarity()) {
            return false;
        }

        $listingStatus = $this->materialListing?->status;
        $requirementStatus = $this->materialRequirement?->status;

        return ! in_array($listingStatus, ['completed', 'archived'], true)
            && ! in_array($requirementStatus, ['fulfilled', 'cancelled', 'archived'], true);
    }

    public static function minimumSimilarity(): float
    {
        return max(0.0, min(1.0, (float) config('matching.min_similarity')));
    }
}
