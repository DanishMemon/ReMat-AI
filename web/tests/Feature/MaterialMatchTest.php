<?php

namespace Tests\Feature;

use App\Exceptions\EmbeddingServiceUnavailableException;
use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialMatchFeedback;
use App\Models\MaterialRequirement;
use App\Models\User;
use App\Support\EmbeddingClient;
use App\Support\MaterialEmbeddingText;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaterialMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->fakeEmbeddingService();
    }

    public function test_inactive_listings_and_requirements_are_excluded(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        MaterialListing::factory()->archived()->create([
            'business_profile_id' => $sellerProfile->id,
            'material_category_id' => $category->id,
        ]);
        MaterialRequirement::factory()->cancelled()->create([
            'business_profile_id' => $buyerProfile->id,
            'material_category_id' => $category->id,
        ]);
        $this->compatibleRequirement($buyerProfile, $category);
        $this->compatibleListing($sellerProfile, $category);

        $this->actingAs($buyer)
            ->post(route('matches.generate'))
            ->assertRedirect(route('matches.index'));

        $this->assertSame(1, MaterialMatch::query()->count());
    }

    public function test_a_business_cannot_match_its_own_listing_to_its_own_requirement(): void
    {
        [$user, $profile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $this->compatibleListing($profile, $category);
        $this->compatibleRequirement($profile, $category);

        $this->actingAs($user)->post(route('matches.generate'));

        $this->assertSame(0, MaterialMatch::query()->count());
    }

    public function test_retrieved_pairs_can_be_recommended_without_matching_units_or_prices(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $this->compatibleListing($sellerProfile, $category, [
            'unit' => 'm',
            'price_per_unit' => null,
        ]);
        $this->compatibleRequirement($buyerProfile, $category, [
            'unit' => 'kg',
            'max_price_per_unit' => null,
        ]);

        $this->actingAs($buyer)->post(route('matches.generate'));

        $this->assertSame(1, MaterialMatch::query()->where('status', 'suggested')->count());
    }

    public function test_valid_compatible_pairs_receive_stored_scores_and_explanations(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);

        $this->actingAs($buyer)
            ->post(route('matches.generate'))
            ->assertRedirect(route('matches.index'))
            ->assertSessionHas('success');

        $match = MaterialMatch::query()->first();

        $this->assertNotNull($match);
        $this->assertSame($listing->id, $match->material_listing_id);
        $this->assertSame($requirement->id, $match->material_requirement_id);
        $this->assertSame('suggested', $match->status);
        $this->assertNotNull($match->semantic_similarity);
        $this->assertIsArray($match->explanation);
        $this->assertSame('semantic-retrieval', $match->explanation['method'] ?? null);
        $this->assertArrayHasKey('retrieved_facts', $match->explanation);
        $this->assertArrayHasKey('semantic_similarity', $match->explanation);

        foreach (['semantic_similarity', 'compatibility_score', 'final_score'] as $field) {
            $this->assertGreaterThanOrEqual(0, (float) $match->{$field});
            $this->assertLessThanOrEqual(1, (float) $match->{$field});
        }

        $listing->refresh();
        $requirement->refresh();
        $this->assertNotNull($listing->embedding);
        $this->assertNotNull($requirement->embedding);
        $this->assertSame(config('matching.embedding_model'), $listing->embedding_model);
    }

    public function test_repeated_generation_does_not_create_duplicate_records(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $this->compatibleListing($sellerProfile, $category);
        $this->compatibleRequirement($buyerProfile, $category);

        $this->actingAs($buyer)->post(route('matches.generate'));
        $this->actingAs($buyer)->post(route('matches.generate'));

        $this->assertSame(1, MaterialMatch::query()->count());
    }

    public function test_accepted_and_rejected_decisions_are_preserved_during_refresh(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);

        $match = $this->storedMatch($listing, $requirement, [
            'status' => 'accepted',
            'final_score' => 0.5,
        ]);

        $this->actingAs($buyer)->post(route('matches.generate'));

        $match->refresh();
        $this->assertSame('accepted', $match->status);
        $this->assertSame('0.50000', (string) $match->final_score);

        $match->update(['status' => 'rejected']);
        $this->actingAs($buyer)->post(route('matches.generate'));
        $this->assertSame('rejected', $match->fresh()->status);
        $this->assertSame('0.50000', (string) $match->fresh()->final_score);
    }

    public function test_unseen_suggested_matches_remain_suggested_after_repeated_runs(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $closeListing = $this->compatibleListing($sellerProfile, $category, [
            'title' => 'Surplus cotton greige fabric rolls',
        ]);
        $farListing = $this->compatibleListing($sellerProfile, $category, [
            'title' => 'Stainless steel sheet offcuts',
            'material_name' => 'Stainless steel offcuts',
            'description' => '304 stainless steel sheet offcuts from instrument manufacturing.',
        ]);

        $this->storeVector($requirement, $this->axisVector(0), MaterialEmbeddingText::forRequirement($requirement->fresh('materialCategory')));
        $this->storeVector($closeListing, $this->axisVector(0), MaterialEmbeddingText::forListing($closeListing->fresh('materialCategory')));
        $this->storeVector($farListing, $this->axisVector(1), MaterialEmbeddingText::forListing($farListing->fresh('materialCategory')));

        $unseen = $this->storedMatch($farListing, $requirement, [
            'status' => 'suggested',
            'semantic_similarity' => 0.41,
            'final_score' => 0.41,
        ]);

        $this->actingAs($buyer)->post(route('matches.generate'));
        $this->actingAs($buyer)->post(route('matches.generate'));

        $unseen->refresh();
        $this->assertSame('suggested', $unseen->status);
        $this->assertSame('0.41000', (string) $unseen->final_score);
        $this->assertSame(2, MaterialMatch::query()->count());
        $this->assertSame(0, MaterialMatch::query()->where('status', 'expired')->count());
    }

    public function test_completed_and_archived_listings_are_excluded_from_new_matching(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $this->compatibleRequirement($buyerProfile, $category);
        $this->compatibleListing($sellerProfile, $category, ['status' => 'completed']);
        $this->compatibleListing($sellerProfile, $category, ['status' => 'archived']);

        $this->actingAs($buyer)->post(route('matches.generate'));

        $this->assertSame(0, MaterialMatch::query()->count());
    }

    public function test_fulfilled_cancelled_and_archived_requirements_are_excluded_from_new_matching(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $this->compatibleListing($sellerProfile, $category);
        $this->compatibleRequirement($buyerProfile, $category, ['status' => 'fulfilled']);
        $this->compatibleRequirement($buyerProfile, $category, ['status' => 'cancelled']);
        $this->compatibleRequirement($buyerProfile, $category, ['status' => 'archived']);

        $this->actingAs($buyer)->post(route('matches.generate'));

        $this->assertSame(0, MaterialMatch::query()->count());
    }

    public function test_suggestions_for_inactive_records_are_not_shown_as_actionable(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $match = $this->storedMatch($listing, $requirement, [
            'status' => 'suggested',
        ]);

        $listing->update(['status' => 'archived']);

        $this->actingAs($buyer)
            ->get(route('matches.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('requirementMatches.data', 0)
                ->has('listingMatches.data', 0)
                ->where('counts.suggested', 0)
            );

        $this->actingAs($buyer)
            ->get(route('matches.show', $match))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('match.actionable', false)
            );

        $this->actingAs($buyer)
            ->patch(route('matches.accept', $match))
            ->assertRedirect(route('matches.show', $match))
            ->assertSessionHas('error');

        $this->assertSame('suggested', $match->fresh()->status);
        $this->assertSame(1, MaterialMatch::query()->count());
    }

    public function test_matching_works_from_listings_as_well_as_requirements(): void
    {
        [$seller, $sellerProfile] = $this->businessUser();
        [, $buyerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);

        $this->actingAs($seller)
            ->post(route('matches.generate'))
            ->assertRedirect(route('matches.index'));

        $match = MaterialMatch::query()->first();
        $this->assertNotNull($match);
        $this->assertSame($listing->id, $match->material_listing_id);
        $this->assertSame($requirement->id, $match->material_requirement_id);
        $this->assertSame('suggested', $match->status);
    }

    public function test_matching_keeps_every_candidate_above_the_similarity_cutoff(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $this->storeVector(
            $requirement,
            $this->axisVector(0),
            MaterialEmbeddingText::forRequirement($requirement->fresh('materialCategory')),
        );

        for ($index = 0; $index < 10; $index++) {
            $listing = $this->compatibleListing($sellerProfile, $category, [
                'title' => 'Similar cotton listing '.$index,
            ]);
            $this->storeVector(
                $listing,
                $this->axisVector(0),
                MaterialEmbeddingText::forListing($listing->fresh('materialCategory')),
            );
        }

        $weakListing = $this->compatibleListing($sellerProfile, $category, [
            'title' => 'Unrelated steel listing',
            'material_name' => 'Steel scrap',
        ]);
        $this->storeVector(
            $weakListing,
            $this->axisVector(1),
            MaterialEmbeddingText::forListing($weakListing->fresh('materialCategory')),
        );

        MaterialMatch::query()->delete();

        $this->actingAs($buyer)->post(route('matches.generate'));

        $this->assertSame(10, MaterialMatch::query()->count());
        $this->assertFalse(
            MaterialMatch::query()->where('material_listing_id', $weakListing->id)->exists()
        );
    }

    public function test_suggested_matches_below_the_similarity_cutoff_are_not_shown(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $weakMatch = $this->storedMatch($listing, $requirement, [
            'status' => 'suggested',
            'semantic_similarity' => 0.32,
            'final_score' => 0.32,
        ]);

        $this->actingAs($buyer)
            ->get(route('matches.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('requirementMatches.data', 0)
                ->where('counts.suggested', 0)
            );

        $this->actingAs($buyer)
            ->get(route('matches.show', $weakMatch))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('match.actionable', false)
            );

        $this->actingAs($buyer)
            ->patch(route('matches.accept', $weakMatch))
            ->assertRedirect(route('matches.show', $weakMatch))
            ->assertSessionHas('error');

        $this->assertSame('suggested', $weakMatch->fresh()->status);
    }

    public function test_matches_index_separates_requirement_matches_from_listing_matches(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [$seller, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $match = $this->storedMatch($listing, $requirement, [
            'status' => 'suggested',
        ]);

        $this->actingAs($buyer)
            ->get(route('matches.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('requirementMatches.data', 1)
                ->where('requirementMatches.data.0.id', $match->id)
                ->has('listingMatches.data', 0)
            );

        $this->actingAs($seller)
            ->get(route('matches.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('listingMatches.data', 1)
                ->where('listingMatches.data.0.id', $match->id)
                ->has('requirementMatches.data', 0)
            );
    }

    public function test_matches_index_can_be_filtered_to_one_listing_or_requirement(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [$seller, $sellerProfile] = $this->businessUser();
        [, $otherProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category, ['title' => 'Seller cotton']);
        $otherListing = $this->compatibleListing($sellerProfile, $category, [
            'title' => 'Seller steel scrap',
            'material_name' => 'Steel scrap',
        ]);
        $requirement = $this->compatibleRequirement($buyerProfile, $category, ['title' => 'Buyer cotton']);
        $otherRequirement = $this->compatibleRequirement($buyerProfile, $category, [
            'title' => 'Buyer steel scrap',
            'material_name' => 'Steel scrap',
        ]);
        $foreignListing = $this->compatibleListing($otherProfile, $category);
        $this->storedMatch($listing, $requirement);
        $otherMatch = $this->storedMatch($otherListing, $otherRequirement);
        $listingMatchCount = MaterialMatch::query()
            ->presentable()
            ->where('material_listing_id', $listing->id)
            ->count();
        $requirementMatchCount = MaterialMatch::query()
            ->presentable()
            ->where('material_requirement_id', $requirement->id)
            ->count();

        $this->actingAs($seller)
            ->get(route('matches.index', ['listing_id' => $listing->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.listing_id', $listing->id)
                ->where('filters.listing_title', 'Seller cotton')
                ->has('listingMatches.data', $listingMatchCount)
                ->where('listingMatches.data.0.material_listing.id', $listing->id)
                ->has('requirementMatches.data', 0)
                ->where('counts.total', $listingMatchCount)
                ->where('listingMatches.data', fn ($matches) => collect($matches)->every(
                    fn ($match) => (int) $match['material_listing']['id'] === $listing->id
                        && (int) $match['id'] !== $otherMatch->id
                ))
            );

        $this->actingAs($buyer)
            ->get(route('matches.index', ['requirement_id' => $requirement->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.requirement_id', $requirement->id)
                ->where('filters.requirement_title', 'Buyer cotton')
                ->has('requirementMatches.data', $requirementMatchCount)
                ->where('requirementMatches.data.0.material_requirement.id', $requirement->id)
                ->has('listingMatches.data', 0)
                ->where('counts.total', $requirementMatchCount)
                ->where('requirementMatches.data', fn ($matches) => collect($matches)->every(
                    fn ($match) => (int) $match['material_requirement']['id'] === $requirement->id
                        && (int) $match['id'] !== $otherMatch->id
                ))
            );

        $this->actingAs($seller)
            ->get(route('matches.index', ['listing_id' => $foreignListing->id]))
            ->assertNotFound();
    }

    public function test_match_show_includes_the_other_business_contact_details(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [$seller, $sellerProfile] = $this->businessUser();
        $sellerProfile->update(['phone' => '03001234567']);
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $match = $this->storedMatch($listing, $requirement);

        $this->actingAs($buyer)
            ->get(route('matches.show', $match))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('match.counterpart.business_profile_id', $sellerProfile->id)
                ->where('match.counterpart.phone', '03001234567')
                ->where('match.counterpart.email', $seller->email)
            );
    }

    public function test_embedding_failure_during_generation_leaves_existing_matches_unchanged(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $match = $this->storedMatch($listing, $requirement, [
            'final_score' => 0.66,
            'status' => 'suggested',
        ]);

        $listing->forceFill([
            'embedding' => null,
            'embedding_model' => null,
            'embedding_content_hash' => null,
            'embedded_at' => null,
        ])->saveQuietly();

        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->once()->andReturn(true);
        $client->shouldReceive('embed')->andThrow(new EmbeddingServiceUnavailableException('The embedding service is unavailable.'));
        $this->app->instance(EmbeddingClient::class, $client);

        $this->actingAs($buyer)
            ->post(route('matches.generate'))
            ->assertRedirect(route('matches.index'))
            ->assertSessionHas('error');

        $match->refresh();
        $this->assertSame('suggested', $match->status);
        $this->assertSame('0.66000', (string) $match->final_score);
        $this->assertSame(1, MaterialMatch::query()->count());
    }

    public function test_unauthorized_users_cannot_access_private_match_details_or_modify_decisions(): void
    {
        [$owner, $ownerProfile] = $this->businessUser();
        [$other] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($ownerProfile, $category);
        $match = $this->storedMatch($listing, $requirement);

        $this->actingAs($other)->get(route('matches.show', $match))->assertNotFound();
        $this->actingAs($other)->patch(route('matches.accept', $match))->assertNotFound();
        $this->actingAs($other)->patch(route('matches.reject', $match))->assertNotFound();

        $this->actingAs($owner)->get(route('matches.show', $match))->assertOk();
    }

    public function test_feedback_validation_and_ownership_checks_work(): void
    {
        [$owner, $ownerProfile] = $this->businessUser();
        [$other] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($ownerProfile, $category);
        $match = $this->storedMatch($listing, $requirement);

        $this->actingAs($owner)
            ->from(route('matches.show', $match))
            ->post(route('matches.feedback', $match), ['feedback' => 'maybe'])
            ->assertRedirect(route('matches.show', $match))
            ->assertSessionHasErrors('feedback');

        $this->actingAs($other)
            ->post(route('matches.feedback', $match), ['feedback' => 'relevant'])
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('matches.feedback', $match), [
                'feedback' => 'contacted',
                'comment' => 'Reached out to the seller.',
            ])
            ->assertRedirect(route('matches.show', $match));

        $this->assertDatabaseHas('material_match_feedback', [
            'material_match_id' => $match->id,
            'user_id' => $owner->id,
            'feedback' => 'contacted',
        ]);
        $this->assertSame(1, MaterialMatchFeedback::query()->count());
        $this->assertSame('suggested', $match->fresh()->status);
    }

    public function test_ai_service_failures_are_handled_without_corrupting_existing_data(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();
        $listing = $this->compatibleListing($sellerProfile, $category);
        $requirement = $this->compatibleRequirement($buyerProfile, $category);
        $match = $this->storedMatch($listing, $requirement, [
            'final_score' => 0.77,
            'status' => 'suggested',
        ]);
        $originalEmbedding = $listing->fresh()->embedding;
        $originalHash = $listing->fresh()->embedding_content_hash;

        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->once()->andReturn(false);
        $this->app->instance(EmbeddingClient::class, $client);

        $this->actingAs($buyer)
            ->post(route('matches.generate'))
            ->assertRedirect(route('matches.index'))
            ->assertSessionHas('error');

        $match->refresh();
        $listing->refresh();
        $this->assertSame('0.77000', (string) $match->final_score);
        $this->assertSame(1, MaterialMatch::query()->count());
        $this->assertSame($originalHash, $listing->embedding_content_hash);
        $this->assertEquals($originalEmbedding, $listing->embedding);
    }

    public function test_incomplete_business_profile_cannot_access_matches(): void
    {
        $user = User::factory()->create();
        $user->assignRole('business');

        $this->actingAs($user)
            ->get(route('matches.index'))
            ->assertRedirect(route('business-profile.edit'));
    }

    public function test_matches_index_explains_when_generation_has_not_run(): void
    {
        [$user] = $this->businessUser();

        $this->actingAs($user)
            ->get(route('matches.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Matches/Index')
                ->where('generation.has_generated', false)
                ->has('requirementMatches.data', 0)
                ->has('listingMatches.data', 0)
            );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function storedMatch(
        MaterialListing $listing,
        MaterialRequirement $requirement,
        array $overrides = [],
    ): MaterialMatch {
        $match = MaterialMatch::query()->firstOrNew([
            'material_listing_id' => $listing->id,
            'material_requirement_id' => $requirement->id,
        ]);

        $match->fill(array_merge([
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
        ], $overrides))->save();

        return $match->fresh();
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
    private function storeVector(MaterialListing|MaterialRequirement $record, array $vector, string $text): void
    {
        $record->forceFill([
            'embedding' => $vector,
            'embedding_model' => config('matching.embedding_model'),
            'embedding_content_hash' => MaterialEmbeddingText::hash(
                $text,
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function compatibleListing(BusinessProfile $profile, MaterialCategory $category, array $overrides = []): MaterialListing
    {
        return MaterialListing::factory()->create(array_merge([
            'business_profile_id' => $profile->id,
            'material_category_id' => $category->id,
            'title' => 'Surplus cotton fabric',
            'material_name' => 'Cotton fabric',
            'quantity' => 100,
            'unit' => 'kg',
            'condition' => 'Good',
            'price_per_unit' => 250,
            'currency' => 'PKR',
            'material_properties' => ['grade' => 'A'],
            'status' => 'active',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function compatibleRequirement(BusinessProfile $profile, MaterialCategory $category, array $overrides = []): MaterialRequirement
    {
        return MaterialRequirement::factory()->create(array_merge([
            'business_profile_id' => $profile->id,
            'material_category_id' => $category->id,
            'title' => 'Need cotton fabric',
            'material_name' => 'Cotton fabric',
            'quantity' => 80,
            'unit' => 'kg',
            'max_price_per_unit' => 300,
            'currency' => 'PKR',
            'acceptable_conditions' => ['Good', 'Fair'],
            'required_properties' => ['grade' => 'A'],
            'status' => 'active',
        ], $overrides));
    }
}
