<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\User;
use Database\Seeders\MaterialListingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialListingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_seeder_creates_categories_sample_sellers_and_listings(): void
    {
        $this->seed(MaterialListingSeeder::class);

        $this->assertGreaterThan(0, MaterialCategory::query()->count());
        $this->assertGreaterThan(0, MaterialListing::query()->count());
        $this->assertTrue(
            User::query()->where('email', 'seller.lahore.plastics@remat.example')->exists()
        );
        $this->assertTrue(
            MaterialListing::query()->where('status', 'active')->exists()
        );
        $this->assertFalse(
            MaterialListing::query()->whereNull('material_category_id')->exists()
        );
    }

    public function test_listing_seeder_is_idempotent(): void
    {
        $this->seed(MaterialListingSeeder::class);

        $categoryCount = MaterialCategory::query()->count();
        $listingCount = MaterialListing::query()->count();
        $userCount = User::query()->count();

        $this->seed(MaterialListingSeeder::class);

        $this->assertSame($categoryCount, MaterialCategory::query()->count());
        $this->assertSame($listingCount, MaterialListing::query()->count());
        $this->assertSame($userCount, User::query()->count());
    }

    public function test_listing_seeder_adds_starter_listings_for_an_existing_business_without_listings(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('business');
        $profile = BusinessProfile::factory()->create([
            'user_id' => $user->id,
            'business_name' => 'Existing Mill',
            'city' => 'Karachi',
        ]);

        $this->seed(MaterialListingSeeder::class);

        $this->assertGreaterThan(0, $profile->materialListings()->count());
        $this->assertTrue(
            $profile->materialListings()->where('city', 'Karachi')->exists()
        );
    }

    public function test_listing_seeder_does_not_overwrite_existing_business_listings(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('business');
        $profile = BusinessProfile::factory()->create([
            'user_id' => $user->id,
            'city' => 'Karachi',
        ]);
        $category = MaterialCategory::factory()->create();
        $existing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'material_category_id' => $category->id,
            'title' => 'Owner created listing',
        ]);

        $this->seed(MaterialListingSeeder::class);

        $this->assertSame(1, $profile->materialListings()->count());
        $this->assertTrue(
            $profile->materialListings()->whereKey($existing->id)->exists()
        );
    }
}
