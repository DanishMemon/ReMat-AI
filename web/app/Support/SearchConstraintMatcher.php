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
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     */
    private function meetsHardConstraints(MaterialListing $listing, array $constraints): bool
    {
        foreach (SearchConstraintExtractor::FIELDS as $field) {
            $constraint = $constraints[$field] ?? null;

            if (! is_array($constraint) || ($constraint['strength'] ?? null) !== 'hard' || $constraint['value'] === null) {
                continue;
            }

            if (! $this->passes($listing, $field, $constraint['value'], $constraints)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     */
    private function passes(MaterialListing $listing, string $field, mixed $value, array $constraints): bool
    {
        return match ($field) {
            'material' => $this->materialMatches($listing, (string) $value),
            'quantity' => $this->quantityMatches($listing, (float) $value, $constraints),
            'unit' => $this->unitMatches($listing, (string) $value, $constraints),
            'max_price' => $this->priceMatches($listing, (float) $value, $constraints),
            'currency' => $this->currencyMatches($listing, (string) $value),
            'price_basis' => true,
            'condition' => strcasecmp((string) $listing->condition, (string) $value) === 0,
            'location' => strcasecmp((string) $listing->city, (string) $value) === 0,
            default => false,
        };
    }

    private function materialMatches(MaterialListing $listing, string $material): bool
    {
        $listing->loadMissing('materialCategory');
        $haystack = mb_strtolower(implode(' ', array_filter([
            $listing->title,
            $listing->material_name,
            $listing->materialCategory?->name,
        ])));
        $tokens = preg_split('/\s+/', mb_strtolower($material)) ?: [];

        foreach ($tokens as $token) {
            if ($token !== '' && ! str_contains($haystack, $token)) {
                return false;
            }
        }

        return $tokens !== [];
    }

    /**
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     */
    private function quantityMatches(MaterialListing $listing, float $quantity, array $constraints): bool
    {
        $unit = $this->hardValue($constraints, 'unit');

        if (! is_string($unit) || $listing->quantity === null || $listing->unit === null) {
            return false;
        }

        $available = MaterialMatchCompatibility::convertQuantity((float) $listing->quantity, (string) $listing->unit, $unit);

        return $available !== null && $available + 0.000001 >= $quantity;
    }

    /**
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     */
    private function unitMatches(MaterialListing $listing, string $unit, array $constraints): bool
    {
        if ($this->hardValue($constraints, 'quantity') !== null) {
            return true;
        }

        return MaterialMatchCompatibility::unitsAreCompatible($listing->unit, $unit);
    }

    /**
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     */
    private function priceMatches(MaterialListing $listing, float $maxPrice, array $constraints): bool
    {
        $basis = $this->hardValue($constraints, 'price_basis');
        $currency = $this->hardValue($constraints, 'currency');

        if (! is_string($currency) || $listing->price_per_unit === null) {
            return false;
        }

        if (strcasecmp((string) $listing->currency, $currency) !== 0) {
            return false;
        }

        if ($basis === 'total') {
            if ($listing->quantity === null) {
                return false;
            }

            return ((float) $listing->quantity * (float) $listing->price_per_unit) <= $maxPrice;
        }

        $unit = $this->hardValue($constraints, 'unit');

        if (! is_string($unit)) {
            return $basis !== 'per_unit' && (float) $listing->price_per_unit <= $maxPrice;
        }

        $price = MaterialMatchCompatibility::convertPricePerUnit(
            (float) $listing->price_per_unit,
            (string) $listing->unit,
            $unit,
        );

        return $price !== null && $price <= $maxPrice;
    }

    private function currencyMatches(MaterialListing $listing, string $currency): bool
    {
        return strcasecmp((string) $listing->currency, $currency) === 0;
    }

    /**
     * @param  array<string, array{value: mixed, strength: string}>  $constraints
     */
    private function hardValue(array $constraints, string $field): mixed
    {
        $constraint = $constraints[$field] ?? null;

        if (! is_array($constraint) || ($constraint['strength'] ?? null) !== 'hard') {
            return null;
        }

        return $constraint['value'];
    }
}
