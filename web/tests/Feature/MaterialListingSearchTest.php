<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\User;
use App\Support\EmbeddingClient;
use App\Support\ListingEmbedder;
use App\Support\MaterialEmbeddingText;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaterialListingSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var (\Closure(\Illuminate\Http\Client\Request): mixed)|null
     */
    private $embeddingFake = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->fakeEmbeddingService();
    }

    public function test_creating_a_listing_persists_a_384_dimension_embedding(): void
    {
        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create(['name' => 'Cotton']);

        $this->actingAs($user)->post(route('materials.store'), [
            'material_category_id' => $category->id,
            'title' => 'Surplus cotton rolls',
            'description' => 'Clean cotton fabric leftover from production.',
            'material_name' => 'Cotton fabric',
            'quantity' => 50,
            'unit' => 'kg',
            'city' => 'Karachi',
        ])->assertSessionHas('success');

        $listing = MaterialListing::query()->first();

        $this->assertNotNull($listing);
        $this->assertIsArray($listing->embedding);
        $this->assertCount(384, $listing->embedding);
        $this->assertSame(config('matching.embedding_model'), $listing->embedding_model);
        $this->assertSame(
            MaterialEmbeddingText::hash(
                MaterialEmbeddingText::forListing($listing->fresh('materialCategory')),
                (string) config('matching.embedding_model'),
            ),
            $listing->embedding_content_hash,
        );
    }

    public function test_updating_searchable_fields_regenerates_the_embedding(): void
    {
        [$user, $profile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'title' => 'Surplus cotton rolls',
            'material_name' => 'Cotton fabric',
            'description' => 'Clean cotton fabric leftover from production.',
        ]);

        app(ListingEmbedder::class)->sync($listing);
        $originalHash = $listing->fresh()->embedding_content_hash;

        $this->actingAs($user)->put(route('materials.update', $listing), [
            'material_category_id' => $listing->material_category_id,
            'title' => 'Surplus polyester rolls',
            'description' => 'Unused polyester fabric leftover from production.',
            'material_name' => 'Polyester fabric',
            'quantity' => $listing->quantity,
            'unit' => $listing->unit,
            'city' => $listing->city,
            'currency' => $listing->currency,
            'country_code' => $listing->country_code,
            'status' => 'active',
        ])->assertSessionHas('success');

        $listing->refresh();

        $this->assertNotSame($originalHash, $listing->embedding_content_hash);
        $this->assertSame(
            MaterialEmbeddingText::hash(
                MaterialEmbeddingText::forListing($listing->fresh('materialCategory')),
                (string) config('matching.embedding_model'),
            ),
            $listing->embedding_content_hash,
        );
    }

    public function test_changing_quantity_does_not_change_the_searchable_embedding_hash(): void
    {
        [, $profile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'quantity' => 50,
        ]);

        app(ListingEmbedder::class)->sync($listing);
        $originalHash = $listing->fresh()->embedding_content_hash;
        $originalEmbeddedAt = $listing->fresh()->embedded_at;

        $listing->update(['quantity' => 80]);
        $listing->refresh();

        $this->assertSame($originalHash, $listing->embedding_content_hash);
        $this->assertEquals($originalEmbeddedAt, $listing->embedded_at);
        $this->assertSame('80.000', (string) $listing->quantity);
    }

    public function test_backfill_command_embeds_listings_that_have_no_vector(): void
    {
        [, $profile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
        ]);
        $listing->forceFill([
            'embedding' => null,
            'embedding_model' => null,
            'embedding_content_hash' => null,
            'embedded_at' => null,
        ])->saveQuietly();

        $this->assertNull($listing->fresh()->embedding);

        $this->artisan('listings:embed')
            ->expectsOutputToContain('Updated: 1')
            ->assertSuccessful();

        $listing->refresh();

        $this->assertIsArray($listing->embedding);
        $this->assertCount(384, $listing->embedding);
    }

    public function test_search_ranks_the_closer_listing_first_and_returns_real_records(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $cotton = MaterialListing::factory()->create([
            'business_profile_id' => $sellerProfile->id,
            'material_category_id' => $category->id,
            'title' => 'Surplus cotton greige fabric rolls',
            'material_name' => 'Cotton greige fabric',
            'description' => 'Unused cotton greige fabric leftover from a cancelled export order.',
            'quantity' => 2400,
            'unit' => 'm',
            'price_per_unit' => 180,
            'city' => 'Faisalabad',
            'status' => 'active',
        ]);
        $steel = MaterialListing::factory()->create([
            'business_profile_id' => $sellerProfile->id,
            'material_category_id' => $category->id,
            'title' => 'Stainless steel sheet offcuts',
            'material_name' => 'Stainless steel offcuts',
            'description' => '304 stainless steel sheet offcuts from instrument manufacturing.',
            'status' => 'active',
        ]);

        $this->storeVector($cotton, $this->axisVector(0));
        $this->storeVector($steel, $this->axisVector(1));

        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->andReturn(true);
        $client->shouldReceive('embed')->andReturn([$this->axisVector(0)]);
        $this->app->instance(EmbeddingClient::class, $client);

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'cotton fabric for production']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Search')
                ->where('query', 'cotton fabric for production')
                ->has('results', 2)
                ->where('results.0.id', $cotton->id)
                ->where('results.0.title', 'Surplus cotton greige fabric rolls')
                ->where('results.0.quantity', '2400.000')
                ->where('results.0.unit', 'm')
                ->where('results.0.city', 'Faisalabad')
                ->where('results.1.id', $steel->id)
            );
    }

    public function test_search_excludes_archived_listings(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();

        $active = MaterialListing::factory()->create([
            'business_profile_id' => $sellerProfile->id,
            'title' => 'Active cotton listing',
            'status' => 'active',
        ]);
        $archived = MaterialListing::factory()->archived()->create([
            'business_profile_id' => $sellerProfile->id,
            'title' => 'Archived cotton listing',
        ]);

        $this->storeVector($active, $this->axisVector(0));
        $this->storeVector($archived, $this->axisVector(0));

        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->andReturn(true);
        $client->shouldReceive('embed')->andReturn([$this->axisVector(0)]);
        $this->app->instance(EmbeddingClient::class, $client);

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'cotton']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('results', 1)
                ->where('results.0.id', $active->id)
            );
    }

    public function test_search_reports_provider_failure_without_changing_listings(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $sellerProfile->id,
            'title' => 'Surplus cotton rolls',
        ]);
        $this->storeVector($listing, $this->axisVector(0));

        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->andReturn(false);
        $this->app->instance(EmbeddingClient::class, $client);

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'cotton']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Search')
                ->where('error', 'The embedding service is unavailable. Search could not be completed.')
                ->has('results', 0)
            );

        $listing->refresh();
        $this->assertSame('Surplus cotton rolls', $listing->title);
        $this->assertCount(384, $listing->embedding);
    }

    public function test_embed_client_rejects_unexpected_vector_dimensions(): void
    {
        $this->embeddingFake = fn () => Http::response([
            'model' => config('matching.embedding_model'),
            'dimensions' => 3,
            'embeddings' => [[0.1, 0.2, 0.3]],
        ]);

        $this->expectExceptionMessage('The embedding service returned an unexpected vector size.');

        app(EmbeddingClient::class)->embed(['cotton fabric']);
    }

    private function fakeEmbeddingService(): void
    {
        Http::fake(function ($request) {
            if ($this->embeddingFake) {
                return ($this->embeddingFake)($request);
            }

            if (str_ends_with($request->url(), '/health')) {
                return Http::response([
                    'status' => 'ok',
                    'model' => config('matching.embedding_model'),
                    'dimensions' => 384,
                ]);
            }

            $texts = $request['texts'] ?? [];

            return Http::response([
                'model' => config('matching.embedding_model'),
                'dimensions' => 384,
                'embeddings' => array_map(fn ($text) => $this->vectorFor((string) $text), $texts),
            ]);
        });
    }

    /**
     * @return list<float>
     */
    private function vectorFor(string $text): array
    {
        $vector = array_fill(0, 384, 0.0);
        $vector[0] = 1.0;
        $vector[1] = (crc32($text) % 1000) / 10000;
        $norm = sqrt(array_sum(array_map(fn ($value) => $value ** 2, $vector)));

        return array_map(fn ($value) => $value / $norm, $vector);
    }

    /**
     * @return list<float>
     */
    private function axisVector(int $axis): array
    {
        $vector = array_fill(0, 384, 0.0);
        $vector[$axis] = 1.0;

        return $vector;
    }

    /**
     * @param  list<float>  $vector
     */
    private function storeVector(MaterialListing $listing, array $vector): void
    {
        $listing->forceFill([
            'embedding' => $vector,
            'embedding_model' => config('matching.embedding_model'),
            'embedding_content_hash' => MaterialEmbeddingText::hash(
                MaterialEmbeddingText::forListing($listing->fresh('materialCategory')),
                (string) config('matching.embedding_model'),
            ),
            'embedded_at' => now(),
        ])->saveQuietly();
    }

    /**
     * @return array{0: User, 1: BusinessProfile}
     */
    private function businessUser(): array
    {
        $user = User::factory()->create();
        $user->assignRole('business');
        $profile = BusinessProfile::factory()->create([
            'user_id' => $user->id,
        ]);

        return [$user, $profile];
    }
}
