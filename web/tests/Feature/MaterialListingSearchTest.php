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
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaterialListingSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var (\Closure(Request): mixed)|null
     */
    private $embeddingFake = null;

    /**
     * @var (\Closure(Request): mixed)|null
     */
    private $geminiFake = null;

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
        [$sellerUser, $sellerProfile] = $this->businessUser();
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
                ->where('results.0.is_own', false)
                ->where('results.0.business_profile.id', $sellerProfile->id)
                ->where('results.0.business_profile.business_name', $sellerProfile->business_name)
                ->where('results.0.business_profile.phone', $sellerProfile->phone)
                ->where('results.0.business_profile.email', $sellerUser->email)
                ->where('results.0.featured_image_url', null)
                ->where('results.1.id', $steel->id)
                ->where('results.1.is_own', false)
            );
    }

    public function test_search_results_include_the_listing_featured_image(): void
    {
        Storage::fake('public');

        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create(['name' => 'Cotton']);
        $listing = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Surplus cotton greige fabric rolls',
            'material_name' => 'Cotton greige fabric',
            'description' => 'Unused cotton greige fabric rolls from weaving.',
        ]);
        $path = UploadedFile::fake()->image('featured.jpg')->store('listings/'.$listing->id, 'public');
        $listing->forceFill(['featured_image_path' => $path])->save();
        $this->storeVector($listing, $this->axisVector(0));

        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->andReturn(true);
        $client->shouldReceive('embed')->andReturn([$this->axisVector(0)]);
        $this->app->instance(EmbeddingClient::class, $client);

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'cotton fabric']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('results.0.id', $listing->id)
                ->where('results.0.featured_image_url', $listing->fresh()->featured_image_url)
            );
    }

    public function test_search_returns_more_than_twenty_ranked_listings(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create(['name' => 'Cotton']);

        for ($index = 1; $index <= 21; $index++) {
            $listing = $this->searchListing($sellerProfile->id, $category, [
                'title' => 'Cotton listing '.$index,
                'material_name' => 'Cotton fabric',
            ]);
            $this->storeVector($listing, $this->axisVector(0));
        }

        $this->mockEmbedding($this->axisVector(0));

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'cotton']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('results', 21)
            );
    }

    public function test_search_marks_the_searchers_own_listings(): void
    {
        [$user, $profile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create(['name' => 'Cotton']);

        $own = $this->searchListing($profile->id, $category, [
            'title' => 'Cotton cutting waste bales',
            'material_name' => 'Cotton cutting waste',
            'quantity' => 2600,
            'unit' => 'kg',
        ]);
        $other = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Surplus cotton greige fabric rolls',
            'material_name' => 'Cotton greige fabric',
            'quantity' => 2400,
            'unit' => 'm',
        ]);

        $this->storeVector($own, $this->axisVector(0));
        $this->storeVector($other, $this->axisVector(0));
        $this->mockEmbedding($this->axisVector(0));

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => '1000 kg cotton']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('results', 2)
                ->where('results', fn ($rows) => collect($rows)->firstWhere('id', $own->id)['is_own'] === true)
                ->where('results', fn ($rows) => collect($rows)->firstWhere('id', $other->id)['is_own'] === false)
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

    public function test_search_splits_hard_constraints_without_hiding_relevant_listings(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create(['name' => 'Cotton']);

        $enough = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Surplus cotton greige fabric rolls',
            'material_name' => 'Cotton greige fabric',
            'quantity' => 250,
            'unit' => 'kg',
            'price_per_unit' => 300,
            'currency' => 'PKR',
            'city' => 'Karachi',
            'condition' => 'Good',
        ]);
        $short = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Small cotton sample',
            'material_name' => 'Cotton fabric',
            'quantity' => 40,
            'unit' => 'kg',
            'price_per_unit' => 200,
            'city' => 'Karachi',
        ]);
        $steel = $this->searchListing($sellerProfile->id, MaterialCategory::factory()->create(['name' => 'Steel']), [
            'title' => 'Stainless steel sheet offcuts',
            'material_name' => 'Stainless steel offcuts',
            'quantity' => 500,
            'unit' => 'kg',
            'price_per_unit' => 100,
            'city' => 'Karachi',
        ]);

        $this->storeVector($enough, $this->axisVector(0));
        $this->storeVector($short, $this->axisVector(0));
        $this->storeVector($steel, $this->axisVector(1));
        $this->mockEmbedding($this->axisVector(0));
        $this->fakeGemini($this->constraintPayload([
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'quantity' => ['value' => 200, 'strength' => 'hard'],
            'unit' => ['value' => 'kg', 'strength' => 'hard'],
            'max_price' => ['value' => 400, 'strength' => 'hard'],
            'currency' => ['value' => 'PKR', 'strength' => 'hard'],
            'price_basis' => ['value' => 'per_unit', 'strength' => 'hard'],
            'condition' => ['value' => 'Good', 'strength' => 'preference'],
            'location' => ['value' => 'Karachi', 'strength' => 'hard'],
        ]));

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'two hundred kilos of cotton in Karachi under four hundred rupees per kilogram, preferably good condition']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('extraction.status', 'ok')
                ->where('extraction.constraints.quantity.value', 200)
                ->where('extraction.constraints.unit.value', 'kg')
                ->where('extraction.constraints.max_price.value', 400)
                ->where('extraction.constraints.condition.strength', 'preference')
                ->has('results', 3)
                ->has('meetingRequirements', 1)
                ->where('meetingRequirements.0.id', $enough->id)
                ->has('otherRelevant', 1)
                ->where('otherRelevant.0.id', $short->id)
            );

        $this->assertSame(
            1,
            collect(Http::recorded())
                ->filter(fn (array $pair) => str_contains($pair[0]->url(), 'generativelanguage.googleapis.com'))
                ->count(),
        );
    }

    public function test_other_relevant_section_hides_listings_at_or_below_the_similarity_cutoff(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create(['name' => 'Cotton']);

        $enough = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Surplus cotton greige fabric rolls',
            'material_name' => 'Cotton greige fabric',
            'quantity' => 250,
            'unit' => 'kg',
            'city' => 'Karachi',
        ]);
        $near = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Small cotton sample',
            'material_name' => 'Cotton fabric',
            'quantity' => 40,
            'unit' => 'kg',
            'city' => 'Karachi',
        ]);
        $far = $this->searchListing($sellerProfile->id, MaterialCategory::factory()->create(['name' => 'Steel']), [
            'title' => 'Stainless steel sheet offcuts',
            'material_name' => 'Stainless steel offcuts',
            'quantity' => 500,
            'unit' => 'kg',
            'city' => 'Karachi',
        ]);

        $this->storeVector($enough, $this->axisVector(0));
        $this->storeVector($near, $this->similarityVector(0.40));
        $this->storeVector($far, $this->similarityVector(0.25));
        $this->mockEmbedding($this->axisVector(0));
        $this->fakeGemini($this->constraintPayload([
            'material' => ['value' => 'cotton', 'strength' => 'hard'],
            'quantity' => ['value' => 200, 'strength' => 'hard'],
            'unit' => ['value' => 'kg', 'strength' => 'hard'],
        ]));

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => '200 kg cotton']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('meetingRequirements', 1)
                ->where('meetingRequirements.0.id', $enough->id)
                ->has('otherRelevant', 1)
                ->where('otherRelevant.0.id', $near->id)
            );
    }

    public function test_search_treats_paper_rolls_as_a_match_for_a_kraft_paper_roll_listing(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $paper = MaterialCategory::factory()->create(['name' => 'Paper']);
        $polyester = MaterialCategory::factory()->create(['name' => 'Polyester']);

        $kraft = $this->searchListing($sellerProfile->id, $paper, [
            'title' => 'Kraft paper roll surplus',
            'material_name' => 'Kraft paper',
            'quantity' => 36,
            'unit' => 'roll',
            'city' => 'Islamabad',
        ]);
        $fabric = $this->searchListing($sellerProfile->id, $polyester, [
            'title' => 'Polyester fabric roll surplus',
            'material_name' => 'Polyester fabric',
            'quantity' => 18,
            'unit' => 'roll',
            'city' => 'Karachi',
        ]);

        $this->storeVector($kraft, $this->axisVector(0));
        $this->storeVector($fabric, $this->similarityVector(0.46));
        $this->mockEmbedding($this->axisVector(0));
        $this->fakeGemini($this->constraintPayload([
            'material' => ['value' => 'paper rolls', 'strength' => 'hard'],
            'unit' => ['value' => 'roll', 'strength' => 'hard'],
        ]));

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'paper rolls']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('meetingRequirements', 1)
                ->where('meetingRequirements.0.id', $kraft->id)
                ->has('otherRelevant', 1)
                ->where('otherRelevant.0.id', $fabric->id)
            );
    }

    public function test_search_unwraps_array_wrapped_gemini_constraints(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create(['name' => 'Cotton']);

        $enough = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Cotton cutting waste bales',
            'material_name' => 'Cotton cutting waste',
            'quantity' => 2600,
            'unit' => 'kg',
            'price_per_unit' => 85,
            'currency' => 'PKR',
            'city' => 'Karachi',
        ]);
        $short = $this->searchListing($sellerProfile->id, $category, [
            'title' => 'Surplus cotton yarn cones',
            'material_name' => 'Cotton yarn',
            'quantity' => 750,
            'unit' => 'kg',
            'price_per_unit' => 480,
            'city' => 'Karachi',
        ]);

        $this->storeVector($enough, $this->axisVector(0));
        $this->storeVector($short, $this->axisVector(0));
        $this->mockEmbedding($this->axisVector(0));
        config(['matching.gemini_api_key' => 'test-key']);
        $this->geminiFake = fn () => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([$this->constraintPayload([
                            'material' => ['value' => 'cotton', 'strength' => 'hard'],
                            'quantity' => ['value' => 1000, 'strength' => 'hard'],
                            'unit' => ['value' => 'kg', 'strength' => 'hard'],
                            'location' => ['value' => 'karachi', 'strength' => 'hard'],
                        ])]),
                    ]],
                ],
            ]],
        ]);

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => '1000 kg cotton in karachi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('extraction.status', 'ok')
                ->where('extraction.constraints.quantity.value', 1000)
                ->where('extraction.constraints.location.value', 'karachi')
                ->has('meetingRequirements', 1)
                ->where('meetingRequirements.0.id', $enough->id)
                ->has('otherRelevant', 1)
                ->where('otherRelevant.0.id', $short->id)
            );
    }

    public function test_search_keeps_semantic_results_when_extraction_fails(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $listing = $this->searchListing($sellerProfile->id, MaterialCategory::factory()->create(), [
            'title' => 'Surplus cotton rolls',
            'material_name' => 'Cotton fabric',
        ]);
        $this->storeVector($listing, $this->axisVector(0));
        $this->mockEmbedding($this->axisVector(0));
        config(['matching.gemini_api_key' => 'test-key']);

        foreach ([
            Http::response(['error' => ['message' => 'The service is unavailable']], 503),
            Http::response(['error' => ['message' => 'Rate limit']], 429),
            Http::response(['candidates' => [['content' => ['parts' => [['text' => 'not json']]]]]]),
            Http::failedConnection(),
        ] as $response) {
            $this->geminiFake = fn () => $response;

            $this->actingAs($user)
                ->get(route('materials.search', ['q' => 'cotton 200kg']))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('extraction.status', 'failed')
                    ->has('results', 1)
                    ->where('results.0.id', $listing->id)
                    ->has('meetingRequirements', 0)
                    ->has('otherRelevant', 0)
                );
        }
    }

    public function test_search_keeps_semantic_results_when_the_gemini_key_is_missing(): void
    {
        [$user] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $listing = $this->searchListing($sellerProfile->id, MaterialCategory::factory()->create(), [
            'title' => 'Surplus cotton rolls',
        ]);
        $this->storeVector($listing, $this->axisVector(0));
        $this->mockEmbedding($this->axisVector(0));
        config(['matching.gemini_api_key' => '']);

        $this->actingAs($user)
            ->get(route('materials.search', ['q' => 'under eighty thousand rupees total']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('extraction.status', 'skipped')
                ->has('results', 1)
                ->where('results.0.title', 'Surplus cotton rolls')
            );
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
            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                return $this->geminiFake
                    ? ($this->geminiFake)($request)
                    : Http::response(['error' => ['message' => 'unavailable']], 503);
            }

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
     * @return list<float>
     */
    private function similarityVector(float $similarity): array
    {
        $vector = array_fill(0, 384, 0.0);
        $vector[0] = $similarity;
        $vector[1] = sqrt(max(0.0, 1 - ($similarity ** 2)));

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
     * @param  list<float>  $vector
     */
    private function mockEmbedding(array $vector): void
    {
        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->andReturn(true);
        $client->shouldReceive('embed')->andReturn([$vector]);
        $this->app->instance(EmbeddingClient::class, $client);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function searchListing(int $profileId, MaterialCategory $category, array $attributes): MaterialListing
    {
        return MaterialListing::factory()->create([
            'business_profile_id' => $profileId,
            'material_category_id' => $category->id,
            'status' => 'active',
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $constraints
     */
    private function fakeGemini(array $constraints): void
    {
        config(['matching.gemini_api_key' => 'test-key']);
        $this->geminiFake = fn () => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [
                        ['text' => json_encode($constraints)],
                    ],
                ],
            ]],
        ]);
    }

    /**
     * @param  array<string, array{value: mixed, strength: string}>  $overrides
     * @return array<string, array{value: mixed, strength: string}>
     */
    private function constraintPayload(array $overrides): array
    {
        $payload = [];

        foreach (['material', 'quantity', 'unit', 'max_price', 'currency', 'price_basis', 'condition', 'location'] as $field) {
            $payload[$field] = ['value' => null, 'strength' => 'unknown'];
        }

        return array_replace($payload, $overrides);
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
