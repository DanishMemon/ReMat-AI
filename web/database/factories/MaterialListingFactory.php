<?php

namespace Database\Factories;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialListing>
 */
class MaterialListingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_profile_id' => BusinessProfile::factory(),
            'material_category_id' => MaterialCategory::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'material_name' => fake()->words(2, true),
            'material_properties' => ['grade' => 'A'],
            'quantity' => 100,
            'unit' => 'kg',
            'condition' => 'Good',
            'price_per_unit' => 250,
            'currency' => 'PKR',
            'exchange_allowed' => false,
            'minimum_order_quantity' => 10,
            'city' => 'Lahore',
            'country_code' => 'PK',
            'address' => fake()->streetAddress(),
            'latitude' => 31.5203700,
            'longitude' => 74.3587490,
            'available_from' => now()->toDateString(),
            'available_until' => now()->addMonth()->toDateString(),
            'status' => 'active',
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'archived',
        ]);
    }
}
