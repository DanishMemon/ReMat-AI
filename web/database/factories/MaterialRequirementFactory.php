<?php

namespace Database\Factories;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialRequirement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialRequirement>
 */
class MaterialRequirementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_profile_id' => BusinessProfile::factory(),
            'material_category_id' => MaterialCategory::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'material_name' => fake()->words(2, true),
            'required_properties' => ['grade' => 'A'],
            'quantity' => 80,
            'unit' => 'kg',
            'max_price_per_unit' => 300,
            'currency' => 'PKR',
            'acceptable_conditions' => ['Good', 'Fair'],
            'exchange_accepted' => false,
            'city' => 'Lahore',
            'country_code' => 'PK',
            'maximum_distance_km' => 50,
            'needed_by' => now()->addWeeks(2)->toDateString(),
            'status' => 'active',
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
