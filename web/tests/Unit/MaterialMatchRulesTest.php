<?php

namespace Tests\Unit;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
use App\Support\MaterialMatchCompatibility;
use App\Support\MaterialMatchRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialMatchRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_records_are_incompatible(): void
    {
        [$listing, $requirement] = $this->compatiblePair();
        $listing->update(['status' => 'archived']);

        $result = app(MaterialMatchRules::class)->evaluate($listing->fresh(), $requirement);

        $this->assertFalse($result['compatible']);
        $this->assertNotEmpty($result['hard_failures']);
    }

    public function test_a_business_cannot_match_its_own_records(): void
    {
        [$listing, $requirement] = $this->compatiblePair();
        $requirement->update(['business_profile_id' => $listing->business_profile_id]);

        $result = app(MaterialMatchRules::class)->evaluate($listing->fresh(), $requirement->fresh());

        $this->assertFalse($result['compatible']);
        $this->assertContains(
            'A business cannot match its own listing to its own requirement.',
            $result['hard_failures'],
        );
    }

    public function test_missing_optional_fields_do_not_block_rag_candidates(): void
    {
        [$listing, $requirement] = $this->compatiblePair();
        $listing->update([
            'unit' => 'm',
            'price_per_unit' => null,
            'material_properties' => null,
        ]);
        $requirement->update([
            'unit' => 'kg',
            'max_price_per_unit' => null,
            'required_properties' => null,
        ]);

        $result = app(MaterialMatchRules::class)->evaluate($listing->fresh(), $requirement->fresh());

        $this->assertTrue($result['compatible']);
        $this->assertSame([], $result['hard_failures']);
    }

    public function test_reliable_unit_conversion_is_allowed(): void
    {
        $this->assertTrue(MaterialMatchCompatibility::unitsAreCompatible('kg', 'g'));
        $this->assertSame(1000.0, MaterialMatchCompatibility::convertQuantity(1, 'kg', 'g'));
        $this->assertFalse(MaterialMatchCompatibility::unitsAreCompatible('kg', 'piece'));
    }

    /**
     * @return array{0: MaterialListing, 1: MaterialRequirement}
     */
    private function compatiblePair(): array
    {
        $category = MaterialCategory::factory()->create();
        $seller = BusinessProfile::factory()->create();
        $buyer = BusinessProfile::factory()->create();

        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $seller->id,
            'material_category_id' => $category->id,
            'quantity' => 100,
            'unit' => 'kg',
            'condition' => 'Good',
            'price_per_unit' => 250,
            'currency' => 'PKR',
            'material_properties' => ['grade' => 'A'],
            'status' => 'active',
        ]);

        $requirement = MaterialRequirement::factory()->create([
            'business_profile_id' => $buyer->id,
            'material_category_id' => $category->id,
            'quantity' => 80,
            'unit' => 'kg',
            'max_price_per_unit' => 300,
            'currency' => 'PKR',
            'acceptable_conditions' => ['Good', 'Fair'],
            'required_properties' => ['grade' => 'A'],
            'status' => 'active',
        ]);

        return [$listing, $requirement];
    }
}
