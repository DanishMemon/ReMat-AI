<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
use App\Models\User;
use Database\Seeders\EvaluationCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvaluationCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_evaluation_seeder_adds_five_businesses_without_removing_existing_records(): void
    {
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);

        $existingListing = MaterialListing::factory()->create([
            'title' => 'Keep this existing listing',
        ]);
        $existingRequirement = MaterialRequirement::factory()->create([
            'title' => 'Keep this existing requirement',
        ]);

        $this->seed(EvaluationCatalogSeeder::class);

        $this->assertTrue(MaterialListing::query()->whereKey($existingListing->id)->exists());
        $this->assertTrue(MaterialRequirement::query()->whereKey($existingRequirement->id)->exists());
        $this->assertSame('Keep this existing listing', $existingListing->fresh()->title);
        $this->assertSame('Keep this existing requirement', $existingRequirement->fresh()->title);

        foreach (EvaluationCatalogSeeder::BUSINESSES as $business) {
            $this->assertTrue(User::query()->where('email', $business['email'])->exists());
            $this->assertTrue(
                BusinessProfile::query()
                    ->where('business_name', $business['business_name'])
                    ->where('city', $business['city'])
                    ->exists()
            );
        }

        $evaluationEmails = array_column(EvaluationCatalogSeeder::BUSINESSES, 'email');
        $evaluationProfiles = BusinessProfile::query()
            ->whereHas('user', fn ($query) => $query->whereIn('email', $evaluationEmails))
            ->pluck('id');

        $this->assertCount(5, $evaluationProfiles);
        $this->assertSame(
            5,
            BusinessProfile::query()->whereIn('id', $evaluationProfiles)->pluck('city')->unique()->count()
        );
        $this->assertGreaterThanOrEqual(100, MaterialListing::query()->whereIn('business_profile_id', $evaluationProfiles)->count());
        $this->assertGreaterThanOrEqual(50, MaterialRequirement::query()->whereIn('business_profile_id', $evaluationProfiles)->count());
        $this->assertFalse(
            MaterialListing::query()
                ->whereIn('business_profile_id', $evaluationProfiles)
                ->whereNull('featured_image_path')
                ->exists()
        );
        $this->assertFalse(
            MaterialRequirement::query()
                ->whereIn('business_profile_id', $evaluationProfiles)
                ->whereNull('featured_image_path')
                ->exists()
        );
    }

    public function test_evaluation_seeder_is_idempotent(): void
    {
        Storage::fake('public');

        $this->seed(EvaluationCatalogSeeder::class);

        $listingCount = MaterialListing::query()->count();
        $requirementCount = MaterialRequirement::query()->count();
        $userCount = User::query()->count();
        $profileCount = BusinessProfile::query()->count();

        $this->seed(EvaluationCatalogSeeder::class);

        $this->assertSame($listingCount, MaterialListing::query()->count());
        $this->assertSame($requirementCount, MaterialRequirement::query()->count());
        $this->assertSame($userCount, User::query()->count());
        $this->assertSame($profileCount, BusinessProfile::query()->count());
    }
}
