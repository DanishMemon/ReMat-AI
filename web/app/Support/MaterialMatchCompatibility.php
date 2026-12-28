<?php

namespace App\Support;

use App\Models\MaterialListing;
use App\Models\MaterialRequirement;

class MaterialMatchCompatibility
{
    /**
     * Reliable conversions only. Units outside the same dimension are not interchangeable.
     *
     * @var array<string, array{dimension: string, to_base: float}>
     */
    public const UNIT_CONVERSIONS = [
        'g' => ['dimension' => 'mass', 'to_base' => 1.0],
        'kg' => ['dimension' => 'mass', 'to_base' => 1000.0],
        'ton' => ['dimension' => 'mass', 'to_base' => 1_000_000.0],
        'lb' => ['dimension' => 'mass', 'to_base' => 453.59237],
        'm' => ['dimension' => 'length', 'to_base' => 1.0],
        'm2' => ['dimension' => 'area', 'to_base' => 1.0],
        'm3' => ['dimension' => 'volume', 'to_base' => 1.0],
        'liter' => ['dimension' => 'volume', 'to_base' => 0.001],
        'piece' => ['dimension' => 'count:piece', 'to_base' => 1.0],
        'roll' => ['dimension' => 'count:roll', 'to_base' => 1.0],
        'sheet' => ['dimension' => 'count:sheet', 'to_base' => 1.0],
        'bag' => ['dimension' => 'count:bag', 'to_base' => 1.0],
    ];

    /**
     * Price amounts may be compared only when both sides use the same currency
     * and the units can be converted with a reliable rule.
     */
    public static function canComparePrices(MaterialListing $listing, MaterialRequirement $requirement): bool
    {
        if ($listing->price_per_unit === null || $requirement->max_price_per_unit === null) {
            return false;
        }

        return self::currenciesMatch($listing, $requirement)
            && self::unitsAreCompatible($listing->unit, $requirement->unit);
    }

    public static function currenciesMatch(MaterialListing $listing, MaterialRequirement $requirement): bool
    {
        return strtoupper((string) $listing->currency) === strtoupper((string) $requirement->currency);
    }

    public static function unitsMatch(MaterialListing $listing, MaterialRequirement $requirement): bool
    {
        return strcasecmp((string) $listing->unit, (string) $requirement->unit) === 0;
    }

    public static function unitsAreCompatible(?string $left, ?string $right): bool
    {
        $leftUnit = strtolower(trim((string) $left));
        $rightUnit = strtolower(trim((string) $right));

        if ($leftUnit === '' || $rightUnit === '') {
            return false;
        }

        if ($leftUnit === $rightUnit) {
            return true;
        }

        $leftConversion = self::UNIT_CONVERSIONS[$leftUnit] ?? null;
        $rightConversion = self::UNIT_CONVERSIONS[$rightUnit] ?? null;

        return $leftConversion !== null
            && $rightConversion !== null
            && $leftConversion['dimension'] === $rightConversion['dimension'];
    }

    public static function convertQuantity(float $quantity, string $fromUnit, string $toUnit): ?float
    {
        $from = strtolower(trim($fromUnit));
        $to = strtolower(trim($toUnit));

        if ($from === $to) {
            return $quantity;
        }

        if (! self::unitsAreCompatible($from, $to)) {
            return null;
        }

        $fromConversion = self::UNIT_CONVERSIONS[$from];
        $toConversion = self::UNIT_CONVERSIONS[$to];

        return ($quantity * $fromConversion['to_base']) / $toConversion['to_base'];
    }

    public static function convertPricePerUnit(float $price, string $fromUnit, string $toUnit): ?float
    {
        $convertedQuantity = self::convertQuantity(1.0, $toUnit, $fromUnit);

        if ($convertedQuantity === null) {
            return null;
        }

        return $price * $convertedQuantity;
    }

    /**
     * City matching is country-aware when both sides provide a country code.
     * The same city name in different countries is not treated as a local match.
     */
    public static function locationsMatch(MaterialListing $listing, MaterialRequirement $requirement): bool
    {
        if (strcasecmp((string) $listing->city, (string) $requirement->city) !== 0) {
            return false;
        }

        if ($listing->country_code === null || $requirement->country_code === null) {
            return true;
        }

        return strtoupper((string) $listing->country_code) === strtoupper((string) $requirement->country_code);
    }

    public static function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1, sqrt($a)));
    }
}
