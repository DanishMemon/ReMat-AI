<?php

namespace App\Support;

use App\Models\MaterialListing;
use Illuminate\Support\Collection;

class SearchConstraintMatcher
{
    /**
     * @param  Collection<int, MaterialListing>  $listings
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     * @return array{meeting: Collection<int, MaterialListing>, other: Collection<int, MaterialListing>}
     */
    public function partition(Collection $listings, array $constraints): array
    {
        $hard = collect($constraints)
            ->only(self::COMPARED_FIELDS)
            ->filter(fn (array $constraint) => ($constraint['strength'] ?? null) === 'hard' && $constraint['value'] !== null);

        if ($hard->isEmpty()) {
            return [
                'meeting' => $listings->values(),
                'other' => collect(),
            ];
        }

        $meeting = collect();
        $other = collect();

        foreach ($listings as $listing) {
            if ($this->meetsHardConstraints($listing, $constraints)) {
                $meeting->push($listing);
            } else {
                $other->push($listing);
            }
        }

        return [
            'meeting' => $meeting->values(),
            'other' => $other->values(),
        ];
    }

    /**
     * @var list<string>
     */
    private const COMPARED_FIELDS = [
        'material',
        'quantity',
        'max_price',
        'location',
    ];

    /**
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     */
    private function meetsHardConstraints(MaterialListing $listing, array $constraints): bool
    {
        foreach (self::COMPARED_FIELDS as $field) {
            $constraint = $constraints[$field] ?? null;

            if (! is_array($constraint) || ($constraint['strength'] ?? null) !== 'hard' || $constraint['value'] === null) {
                continue;
            }

            if (! $this->passes($listing, $field, $constraint['value'])) {
                return false;
            }
        }

        return true;
    }

    private function passes(MaterialListing $listing, string $field, mixed $value): bool
    {
        return match ($field) {
            'material' => $this->materialMatches($listing, (string) $value),
            'quantity' => $this->quantityMatches($listing, (float) $value),
            'max_price' => $this->priceMatches($listing, (float) $value),
            'location' => $this->locationMatches($listing, (string) $value),
            default => false,
        };
    }

    private function materialMatches(MaterialListing $listing, string $material): bool
    {
        $listing->loadMissing('materialCategory');
        $haystack = $this->normalizeMaterialText(implode(' ', array_filter([
            $listing->title,
            $listing->material_name,
            $listing->materialCategory?->name,
            $listing->unit,
        ])));
        $tokens = preg_split('/\s+/', $this->normalizeMaterialText($material)) ?: [];

        foreach ($tokens as $token) {
            if ($token !== '' && ! str_contains($haystack, $token)) {
                return false;
            }
        }

        return $tokens !== [];
    }

    private function normalizeMaterialText(string $text): string
    {
        $words = preg_split('/[^a-z0-9]+/', mb_strtolower($text)) ?: [];
        $normalized = [];

        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }

            $normalized[] = $this->singularizeMaterialWord($word);
        }

        return implode(' ', $normalized);
    }

    private function singularizeMaterialWord(string $word): string
    {
        $aliases = [
            'rolls' => 'roll',
            'sheets' => 'sheet',
            'bags' => 'bag',
            'pieces' => 'piece',
            'kilos' => 'kg',
            'kilograms' => 'kg',
            'metres' => 'm',
            'meters' => 'm',
        ];

        if (isset($aliases[$word])) {
            return $aliases[$word];
        }

        if (strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss')) {
            return substr($word, 0, -1);
        }

        return $word;
    }

    private function locationMatches(MaterialListing $listing, string $location): bool
    {
        $city = $this->normalizeLocation((string) $listing->city);
        $extracted = $this->normalizeLocation($location);

        if ($city === '' || $extracted === '') {
            return false;
        }

        return $this->locationContains($extracted, $city)
            || $this->locationContains($city, $extracted);
    }

    private function normalizeLocation(string $value): string
    {
        $normalized = preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($value)) ?? '';

        return trim(preg_replace('/\s+/', ' ', $normalized) ?? '');
    }

    private function locationContains(string $haystack, string $needle): bool
    {
        return str_contains(' '.$haystack.' ', ' '.$needle.' ');
    }

    private function quantityMatches(MaterialListing $listing, float $quantity): bool
    {
        if ($listing->quantity === null) {
            return false;
        }

        return (float) $listing->quantity + 0.000001 >= $quantity;
    }

    private function priceMatches(MaterialListing $listing, float $maxPrice): bool
    {
        if ($listing->price_per_unit === null) {
            return false;
        }

        return (float) $listing->price_per_unit <= $maxPrice;
    }
}
