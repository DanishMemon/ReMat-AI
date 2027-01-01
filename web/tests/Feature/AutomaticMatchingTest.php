<?php

namespace Tests\Feature;

use App\Mail\NewMaterialMatchMail;
use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialRequirement;
use App\Models\User;
use App\Support\EmbeddingClient;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AutomaticMatchingTest extends TestCase
{
    use RefreshDatabase;

    private int $geminiCalls = 0;

    private bool $geminiShouldFail = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        config(['matching.gemini_api_key' => 'test-key']);
        $this->fakeServices();
        Mail::fake();
    }

    public function test_extraction_is_saved_and_reused_when_relevant_text_is_unchanged(): void
    {
        [, $profile] = $this->businessUser();
        $listing = $this->listing($profile);

        $listing->refresh();
        $this->assertSame('ok', $listing->extraction_status);
        $this->assertSame('cotton', $listing->extracted_constraints['material']['value'] ?? null);
        $this->assertSame(1, $this->geminiCalls);

        $listing->update(['address' => 'Updated warehouse address']);
        $this->assertSame(1, $this->geminiCalls);

        $listing->update(['title' => 'Updated cotton fabric rolls']);
        $this->assertSame(2, $this->geminiCalls);
        $this->assertSame('ok', $listing->fresh()->extraction_status);
    }

    public function test_failed_extraction_is_saved_and_retried_later(): void
    {
        [, $sellerProfile] = $this->businessUser();
        [$buyer, $buyerProfile] = $this->businessUser();
        $this->geminiShouldFail = true;

        $listing = $this->listing($sellerProfile);
        $this->assertSame('failed', $listing->fresh()->extraction_status);

        $this->geminiShouldFail = false;
        $this->requirement($buyerProfile);

        $this->actingAs($buyer)->post(route('matches.generate'))->assertRedirect(route('matches.index'));

        $this->assertSame('ok', $listing->fresh()->extraction_status);
        $this->assertGreaterThan(1, $this->geminiCalls);
    }

    public function test_creating_active_records_matches_automatically_and_emails_both_businesses(): void
    {
        [$seller, $sellerProfile] = $this->businessUser();
        [$buyer, $buyerProfile] = $this->businessUser();

        $this->listing($sellerProfile);
        $this->requirement($buyerProfile);

        $this->assertSame(1, MaterialMatch::query()->count());
        $this->assertNotNull(MaterialMatch::query()->first()?->notified_at);

        Mail::assertSent(NewMaterialMatchMail::class, 2);
        Mail::assertSent(NewMaterialMatchMail::class, fn (NewMaterialMatchMail $mail) => $mail->hasTo($seller->email));
        Mail::assertSent(NewMaterialMatchMail::class, fn (NewMaterialMatchMail $mail) => $mail->hasTo($buyer->email));
    }

    public function test_manual_generate_reuses_saved_extraction_without_calling_gemini_again(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();

        $this->listing($sellerProfile);
        $requirement = $this->requirement($buyerProfile);
        $callsAfterCreate = $this->geminiCalls;

        $this->assertSame('ok', $requirement->fresh()->extraction_status);

        $this->actingAs($buyer)
            ->post(route('matches.generate'))
            ->assertRedirect(route('matches.index'))
            ->assertSessionHas('success');

        $this->assertSame($callsAfterCreate, $this->geminiCalls);
        $this->assertSame(1, MaterialMatch::query()->count());
    }

    public function test_repeated_matching_does_not_send_duplicate_new_match_emails(): void
    {
        [$buyer, $buyerProfile] = $this->businessUser();
        [, $sellerProfile] = $this->businessUser();

        $this->listing($sellerProfile);
        $this->requirement($buyerProfile);

        Mail::assertSent(NewMaterialMatchMail::class, 2);

        $this->actingAs($buyer)->post(route('matches.generate'));
        $this->actingAs($buyer)->post(route('matches.generate'));

        Mail::assertSent(NewMaterialMatchMail::class, 2);
        $this->assertSame(1, MaterialMatch::query()->count());
    }

    public function test_listing_creation_succeeds_when_automatic_matching_cannot_run(): void
    {
        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $client = \Mockery::mock(EmbeddingClient::class);
        $client->shouldReceive('health')->andReturn(false);
        $client->shouldReceive('embed')->andReturn([$this->axisVector(0)]);
        $this->app->instance(EmbeddingClient::class, $client);

        $this->actingAs($user)
            ->post(route('materials.store'), [
                'material_category_id' => $category->id,
                'title' => 'Surplus cotton rolls',
                'description' => 'Clean cotton fabric leftover from production.',
                'material_name' => 'Cotton fabric',
                'quantity' => 50,
                'unit' => 'kg',
                'city' => 'Lahore',
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, MaterialListing::query()->count());
        $this->assertSame(0, MaterialMatch::query()->count());
    }

    private function fakeServices(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                $this->geminiCalls++;

                if ($this->geminiShouldFail) {
                    return Http::response(['error' => ['message' => 'unavailable']], 503);
                }

                return Http::response([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode($this->constraintPayload()),
                            ]],
                        ],
                    ]],
                ]);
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
                'embeddings' => array_map(fn () => $this->axisVector(0), $texts),
            ]);
        });
    }

    /**
     * @return array<string, array{value: mixed, strength: string}>
     */
    private function constraintPayload(): array
    {
        $payload = [];

        foreach (['material', 'quantity', 'unit', 'max_price', 'currency', 'price_basis', 'condition', 'location'] as $field) {
            $payload[$field] = ['value' => null, 'strength' => 'unknown'];
        }

        $payload['material'] = ['value' => 'cotton', 'strength' => 'hard'];

        return $payload;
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

    private function cottonCategory(): MaterialCategory
    {
        return MaterialCategory::query()->firstOrCreate(
            ['name' => 'Cotton'],
            ['slug' => 'cotton'],
        );
    }

    private function listing(BusinessProfile $profile): MaterialListing
    {
        return MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'material_category_id' => $this->cottonCategory()->id,
            'title' => 'Surplus cotton fabric',
            'material_name' => 'Cotton fabric',
            'description' => 'Unused cotton fabric leftover from production.',
            'quantity' => 100,
            'unit' => 'kg',
            'city' => 'Lahore',
            'status' => 'active',
        ]);
    }

    private function requirement(BusinessProfile $profile): MaterialRequirement
    {
        return MaterialRequirement::factory()->create([
            'business_profile_id' => $profile->id,
            'material_category_id' => $this->cottonCategory()->id,
            'title' => 'Need cotton fabric',
            'material_name' => 'Cotton fabric',
            'description' => 'Need cotton fabric for production.',
            'quantity' => 80,
            'unit' => 'kg',
            'city' => 'Lahore',
            'status' => 'active',
        ]);
    }
}
