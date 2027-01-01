<?php

namespace App\Support;

use App\Models\MaterialListing;
use App\Models\MaterialRequirement;

class MaterialEmbeddingText
{
    /**
     * Fields that change the listing's searchable meaning.
     *
     * @var list<string>
     */
    public const LISTING_SEARCH_FIELDS = [
        'title',
        'material_name',
        'material_category_id',
        'description',
        'material_properties',
        'condition',
    ];

    public static function forListing(MaterialListing $listing): string
    {
        $listing->loadMissing('materialCategory');

        return self::join([
            'Material listing',
            $listing->title,
            $listing->material_name,
            $listing->materialCategory?->name,
            $listing->description,
            self::properties($listing->material_properties),
            $listing->condition ? 'Condition '.$listing->condition : null,
        ]);
    }

    public static function forRequirement(MaterialRequirement $requirement): string
    {
        $requirement->loadMissing('materialCategory');

        return self::join([
            'Material requirement',
            $requirement->title,
            $requirement->material_name,
            $requirement->materialCategory?->name,
            $requirement->description,
            self::properties($requirement->required_properties),
            $requirement->acceptable_conditions
                ? 'Acceptable conditions '.implode(', ', $requirement->acceptable_conditions)
                : null,
        ]);
    }

    public static function forListingExtraction(MaterialListing $listing): string
    {
        return self::join([
            self::forListing($listing),
            'Quantity '.$listing->quantity.' '.$listing->unit,
            $listing->price_per_unit !== null
                ? 'Price '.$listing->price_per_unit.' '.$listing->currency.' per '.$listing->unit
                : null,
            'Location '.$listing->city.($listing->country_code ? ' '.$listing->country_code : ''),
        ]);
    }

    public static function forRequirementExtraction(MaterialRequirement $requirement): string
    {
        return self::join([
            self::forRequirement($requirement),
            'Quantity '.$requirement->quantity.' '.$requirement->unit,
            $requirement->max_price_per_unit !== null
                ? 'Max price '.$requirement->max_price_per_unit.' '.$requirement->currency.' per '.$requirement->unit
                : null,
            'Location '.$requirement->city.($requirement->country_code ? ' '.$requirement->country_code : ''),
        ]);
    }

    public static function hash(string $text, string $model): string
    {
        return hash('sha256', $model.'|'.$text);
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private static function join(array $parts): string
    {
        return trim(implode('. ', array_values(array_filter(
            array_map(fn ($part) => is_string($part) ? trim($part) : $part, $parts),
            fn ($part) => filled($part),
        ))));
    }

    /**
     * @param  array<string, mixed>|null  $properties
     */
    private static function properties(?array $properties): ?string
    {
        if (! $properties) {
            return null;
        }

        $pairs = [];

        foreach ($properties as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $pairs[] = $key.' '.$value;
            }
        }

        return $pairs === [] ? null : 'Properties '.implode(', ', $pairs);
    }
}
