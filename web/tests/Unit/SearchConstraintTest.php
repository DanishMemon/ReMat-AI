<?php

namespace Tests\Unit;

use App\Models\MaterialListing;
use App\Support\SearchConstraintExtractor;
use App\Support\SearchConstraintMatcher;
use Tests\TestCase;

class SearchConstraintTest extends TestCase
{
    public function test_validation_keeps_explicit_values_and_drops_unknown_or_invalid_ones(): void
    {
        $constraints = (new SearchConstraintExtractor)->validate([
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'quantity' => ['value' => 200, 'strength' => 'hard'],
            'unit' => ['value' => 'kilos', 'strength' => 'hard'],
            'max_price' => ['value' => 400, 'strength' => 'hard'],
            'currency' => ['value' => 'rupees', 'strength' => 'hard'],
            'price_basis' => ['value' => 'per unit', 'strength' => 'hard'],
            'condition' => ['value' => 'Good', 'strength' => 'preference'],
            'location' => ['value' => 'Karachi', 'strength' => 'unknown'],
            'invented' => ['value' => 'steel', 'strength' => 'hard'],
        ]);

        $this->assertSame('cotton', $constraints['material']['value']);
        $this->assertSame(200.0, $constraints['quantity']['value']);
        $this->assertSame('kg', $constraints['unit']['value']);
        $this->assertSame(400.0, $constraints['max_price']['value']);
        $this->assertSame('PKR', $constraints['currency']['value']);
        $this->assertSame('per_unit', $constraints['price_basis']['value']);
        $this->assertSame('preference', $constraints['condition']['strength']);
        $this->assertNull($constraints['location']['value']);
        $this->assertArrayNotHasKey('invented', $constraints);
    }

    public function test_ambiguous_numbers_and_missing_basis_stay_unknown(): void
    {
        $constraints = (new SearchConstraintExtractor)->validate([
            'quantity' => ['value' => 'two hundred', 'strength' => 'hard'],
            'max_price' => ['value' => 80000, 'strength' => 'hard'],
            'currency' => ['value' => 'PKR', 'strength' => 'hard'],
            'price_basis' => ['value' => 'maybe total', 'strength' => 'hard'],
            'unit' => ['value' => 'truck', 'strength' => 'hard'],
        ]);

        $this->assertSame('unknown', $constraints['quantity']['strength']);
        $this->assertSame('unknown', $constraints['unit']['strength']);
        $this->assertSame('unknown', $constraints['price_basis']['strength']);
        $this->assertSame(80000.0, $constraints['max_price']['value']);
    }

    public function test_preferences_do_not_remove_semantically_relevant_listings(): void
    {
        $cheap = $this->listing('Cotton fabric', 300, 120, 'kg', 'Faisalabad');
        $expensive = $this->listing('Cotton yarn', 300, 900, 'kg', 'Lahore');
        $steel = $this->listing('Stainless steel offcuts', 500, 100, 'kg', 'Lahore');

        $partition = (new SearchConstraintMatcher)->partition(collect([$expensive, $cheap, $steel]), [
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'max_price' => ['value' => 200, 'strength' => 'preference'],
            'quantity' => ['value' => null, 'strength' => 'unknown'],
            'unit' => ['value' => null, 'strength' => 'unknown'],
            'currency' => ['value' => null, 'strength' => 'unknown'],
            'price_basis' => ['value' => null, 'strength' => 'unknown'],
            'condition' => ['value' => null, 'strength' => 'unknown'],
            'location' => ['value' => null, 'strength' => 'unknown'],
        ]);

        $this->assertSame(['Cotton yarn', 'Cotton fabric'], $partition['meeting']->pluck('material_name')->all());
        $this->assertSame(['Stainless steel offcuts'], $partition['other']->pluck('material_name')->all());
    }

    public function test_hard_quantity_price_and_location_use_listing_fields(): void
    {
        $enough = $this->listing('Cotton greige fabric', 250, 300, 'kg', 'Karachi', 'Good', 'PKR');
        $short = $this->listing('Cotton fabric', 50, 300, 'kg', 'Karachi');
        $wrongCity = $this->listing('Cotton fabric', 250, 300, 'kg', 'Lahore');
        $tooExpensive = $this->listing('Cotton fabric', 250, 500, 'kg', 'Karachi');

        $constraints = [
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'quantity' => ['value' => 200.0, 'strength' => 'hard'],
            'unit' => ['value' => 'kg', 'strength' => 'hard'],
            'max_price' => ['value' => 400.0, 'strength' => 'hard'],
            'currency' => ['value' => 'PKR', 'strength' => 'hard'],
            'price_basis' => ['value' => 'per_unit', 'strength' => 'hard'],
            'condition' => ['value' => 'Good', 'strength' => 'hard'],
            'location' => ['value' => 'Karachi', 'strength' => 'hard'],
        ];

        $partition = (new SearchConstraintMatcher)->partition(
            collect([$wrongCity, $tooExpensive, $short, $enough]),
            $constraints,
        );

        $this->assertCount(1, $partition['meeting']);
        $this->assertSame('Cotton greige fabric', $partition['meeting']->first()->material_name);
        $this->assertCount(3, $partition['other']);
    }

    public function test_location_matches_when_extracted_city_includes_country_text(): void
    {
        $multan = $this->listing('Cotton fabric', 250, 300, 'kg', 'Multan');
        $lahore = $this->listing('Cotton fabric', 250, 300, 'kg', 'Lahore');

        $partition = (new SearchConstraintMatcher)->partition(collect([$lahore, $multan]), [
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'quantity' => ['value' => null, 'strength' => 'unknown'],
            'unit' => ['value' => null, 'strength' => 'unknown'],
            'max_price' => ['value' => null, 'strength' => 'unknown'],
            'currency' => ['value' => null, 'strength' => 'unknown'],
            'price_basis' => ['value' => null, 'strength' => 'unknown'],
            'condition' => ['value' => null, 'strength' => 'unknown'],
            'location' => ['value' => 'Multan PK', 'strength' => 'hard'],
        ]);

        $this->assertSame(['Multan'], $partition['meeting']->pluck('city')->all());
        $this->assertSame(['Lahore'], $partition['other']->pluck('city')->all());
    }

    public function test_hard_price_without_basis_compares_listing_unit_price(): void
    {
        $cheap = $this->listing('Cotton cutting waste', 2600, 85, 'kg', 'Karachi');
        $expensive = $this->listing('Cotton greige fabric', 2400, 320, 'kg', 'Faisalabad');

        $partition = (new SearchConstraintMatcher)->partition(collect([$expensive, $cheap]), [
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'quantity' => ['value' => 1000.0, 'strength' => 'hard'],
            'unit' => ['value' => 'kg', 'strength' => 'hard'],
            'max_price' => ['value' => 300.0, 'strength' => 'hard'],
            'currency' => ['value' => 'PKR', 'strength' => 'hard'],
            'price_basis' => ['value' => null, 'strength' => 'unknown'],
            'condition' => ['value' => null, 'strength' => 'unknown'],
            'location' => ['value' => null, 'strength' => 'unknown'],
        ]);

        $this->assertSame(['Cotton cutting waste'], $partition['meeting']->pluck('material_name')->all());
        $this->assertSame(['Cotton greige fabric'], $partition['other']->pluck('material_name')->all());
    }

    public function test_specific_material_rejects_a_different_cotton_product(): void
    {
        $fabric = $this->listing('Cotton fabric', 250, 300, 'm', 'Lahore');
        $yarn = $this->listing('Cotton yarn', 250, 300, 'kg', 'Lahore');
        $waste = $this->listing('Cotton cutting waste', 2500, 80, 'kg', 'Lahore');

        $partition = (new SearchConstraintMatcher)->partition(collect([$yarn, $waste, $fabric]), [
            'material' => ['value' => 'cotton fabric', 'strength' => 'hard'],
            'quantity' => ['value' => null, 'strength' => 'unknown'],
            'unit' => ['value' => null, 'strength' => 'unknown'],
            'max_price' => ['value' => null, 'strength' => 'unknown'],
            'currency' => ['value' => null, 'strength' => 'unknown'],
            'price_basis' => ['value' => null, 'strength' => 'unknown'],
            'condition' => ['value' => null, 'strength' => 'unknown'],
            'location' => ['value' => null, 'strength' => 'unknown'],
        ]);

        $this->assertSame(['Cotton fabric'], $partition['meeting']->pluck('material_name')->all());
        $this->assertEqualsCanonicalizing(['Cotton yarn', 'Cotton cutting waste'], $partition['other']->pluck('material_name')->all());
    }

    public function test_paper_rolls_matches_a_kraft_paper_roll_listing(): void
    {
        $paperRolls = $this->listing('Kraft paper', 36, 4200, 'roll', 'Islamabad', 'New');
        $paperRolls->title = 'Kraft paper roll surplus';
        $fabricRolls = $this->listing('Polyester fabric', 18, 260, 'roll', 'Karachi');
        $fabricRolls->title = 'Polyester fabric roll surplus';

        $partition = (new SearchConstraintMatcher)->partition(collect([$fabricRolls, $paperRolls]), [
            'material' => ['value' => 'paper rolls', 'strength' => 'hard'],
            'quantity' => ['value' => null, 'strength' => 'unknown'],
            'unit' => ['value' => 'roll', 'strength' => 'hard'],
            'max_price' => ['value' => null, 'strength' => 'unknown'],
            'currency' => ['value' => null, 'strength' => 'unknown'],
            'price_basis' => ['value' => null, 'strength' => 'unknown'],
            'condition' => ['value' => null, 'strength' => 'unknown'],
            'location' => ['value' => null, 'strength' => 'unknown'],
        ]);

        $this->assertSame(['Kraft paper roll surplus'], $partition['meeting']->pluck('title')->all());
        $this->assertSame(['Polyester fabric roll surplus'], $partition['other']->pluck('title')->all());
    }

    public function test_price_and_quantity_use_inclusive_thresholds_without_unit_or_currency(): void
    {
        $exact = $this->listing('Cotton fabric', 200, 400, 'kg', 'Karachi');
        $better = $this->listing('Cotton fabric', 260, 350, 'roll', 'Karachi');
        $short = $this->listing('Cotton fabric', 150, 300, 'kg', 'Karachi');
        $expensive = $this->listing('Cotton fabric', 250, 401, 'kg', 'Karachi');

        $partition = (new SearchConstraintMatcher)->partition(collect([$expensive, $short, $better, $exact]), [
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'quantity' => ['value' => 200.0, 'strength' => 'hard'],
            'unit' => ['value' => 'kg', 'strength' => 'hard'],
            'max_price' => ['value' => 400.0, 'strength' => 'hard'],
            'currency' => ['value' => null, 'strength' => 'unknown'],
            'price_basis' => ['value' => null, 'strength' => 'unknown'],
            'condition' => ['value' => 'Good', 'strength' => 'hard'],
            'location' => ['value' => null, 'strength' => 'unknown'],
        ]);

        $this->assertEqualsCanonicalizing(
            [200.0, 260.0],
            $partition['meeting']->map(fn (MaterialListing $listing) => (float) $listing->quantity)->all(),
        );
        $this->assertCount(2, $partition['other']);
    }

    private function listing(
        string $material,
        float $quantity,
        float $price,
        string $unit,
        string $city,
        string $condition = 'Good',
        string $currency = 'PKR',
    ): MaterialListing {
        return new MaterialListing([
            'title' => $material,
            'material_name' => $material,
            'quantity' => $quantity,
            'unit' => $unit,
            'price_per_unit' => $price,
            'currency' => $currency,
            'condition' => $condition,
            'city' => $city,
        ]);
    }
}
