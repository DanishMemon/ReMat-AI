<?php

namespace Tests\Feature;

use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SearchEvaluationMarketplaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchEvaluationMarketplaceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_replaces_old_marketplace_records_with_the_500_evaluation_listings(): void
    {
        $this->fakeEmbeddingService();
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create([
            'email' => 'admin@example.com',
        ]);
        $admin->assignRole('admin');

        $oldListing = MaterialListing::factory()->create([
            'title' => 'Old marketplace listing',
        ]);
        $oldRequirement = MaterialRequirement::factory()->create([
            'title' => 'Old marketplace requirement',
        ]);

        $this->seed(SearchEvaluationMarketplaceSeeder::class);

        $this->assertTrue(User::query()->whereKey($admin->id)->exists());
        $this->assertFalse(MaterialListing::query()->whereKey($oldListing->id)->exists());
        $this->assertFalse(MaterialRequirement::query()->whereKey($oldRequirement->id)->exists());
        $this->assertSame(500, MaterialListing::query()->count());
        $this->assertSame(0, MaterialRequirement::query()->count());
        $this->assertSame(500, MaterialListing::query()->whereNotNull('embedding')->count());
        $this->assertSame(10, User::query()->where('email', 'like', 'seller.%.surplus@remat.example')->count());
        $this->assertTrue(
            MaterialListing::query()->where('title', 'Cotton greige fabric rolls')->exists()
        );
    }

    private function fakeEmbeddingService(): void
    {
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/health')) {
                return Http::response([
                    'status' => 'ok',
                    'model' => config('matching.embedding_model'),
                    'dimensions' => 384,
                ]);
            }

            $texts = $request['texts'] ?? [];
            $vector = array_fill(0, 384, 0.0);
            $vector[0] = 1.0;

            return Http::response([
                'model' => config('matching.embedding_model'),
                'dimensions' => 384,
                'embeddings' => array_fill(0, count($texts), $vector),
            ]);
        });
    }
}
