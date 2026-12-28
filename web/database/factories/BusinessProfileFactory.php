<?php

namespace Database\Factories;

use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessProfile>
 */
class BusinessProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'business_name' => fake()->company(),
            'business_type' => 'Manufacturer',
            'description' => fake()->sentence(),
            'phone' => fake()->numerify('03#########'),
            'address' => fake()->streetAddress(),
            'city' => 'Lahore',
            'country_code' => 'PK',
            'latitude' => 31.5203700,
            'longitude' => 74.3587490,
        ];
    }

    public function incomplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'business_name' => '',
            'city' => '',
        ]);
    }
}
