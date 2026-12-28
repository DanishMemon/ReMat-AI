<?php

namespace Database\Factories;

use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialRequirement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialMatch>
 */
class MaterialMatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'material_listing_id' => MaterialListing::factory(),
            'material_requirement_id' => MaterialRequirement::factory(),
            'semantic_similarity' => 0.8,
            'compatibility_score' => 0.9,
            'location_score' => 0.7,
            'price_score' => 0.85,
            'final_score' => 0.82,
            'explanation' => [
                'summary' => 'Factory match for tests.',
            ],
            'status' => 'suggested',
            'generated_at' => now(),
        ];
    }
}
