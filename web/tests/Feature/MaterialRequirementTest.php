<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialRequirement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaterialRequirementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_business_can_view_its_own_requirements(): void
    {
        [$user, $profile] = $this->businessUser();
        $requirement = MaterialRequirement::factory()->create([
            'business_profile_id' => $profile->id,
            'title' => 'Need cotton fabric',
        ]);

        $this->actingAs($user)
            ->get(route('requirements.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Requirements/Index')
                ->has('requirements.data', 1)
                ->where('requirements.data.0.id', $requirement->id)
                ->where('requirements.data.0.matches_count', 0)
                ->where('counts.total', 1)
                ->where('counts.active', 1)
            );

        $this->actingAs($user)
            ->get(route('requirements.show', $requirement))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Requirements/Show')
                ->where('requirement.id', $requirement->id)
                ->where('requirement.matches_count', 0)
            );
    }

    public function test_business_cannot_view_another_business_requirement(): void
    {
        [$owner, $ownerProfile] = $this->businessUser();
        [$other] = $this->businessUser();

        $requirement = MaterialRequirement::factory()->create([
            'business_profile_id' => $ownerProfile->id,
        ]);

        $this->actingAs($other)
            ->get(route('requirements.show', $requirement))
            ->assertNotFound();

        $this->actingAs($other)
            ->get(route('requirements.edit', $requirement))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('requirements.index'))
            ->assertOk();
    }

    public function test_business_can_create_a_valid_requirement(): void
    {
        [$user, $profile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $response = $this->actingAs($user)->post(route('requirements.store'), $this->validPayload([
            'material_category_id' => $category->id,
            'business_profile_id' => 999,
        ]));

        $requirement = MaterialRequirement::query()->first();

        $this->assertNotNull($requirement);
        $response->assertRedirect(route('requirements.show', $requirement));
        $response->assertSessionHas('success');

        $this->assertSame($profile->id, $requirement->business_profile_id);
        $this->assertSame('Need cotton fabric', $requirement->title);
        $this->assertSame('active', $requirement->status);
        $this->assertSame(['grade' => 'A'], $requirement->required_properties);
        $this->assertSame(['Good', 'Fair'], $requirement->acceptable_conditions);
        $this->assertSame('50.00', (string) $requirement->maximum_distance_km);
    }

    public function test_invalid_quantities_and_negative_prices_are_rejected(): void
    {
        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $this->actingAs($user)
            ->from(route('requirements.create'))
            ->post(route('requirements.store'), $this->validPayload([
                'material_category_id' => $category->id,
                'quantity' => 0,
            ]))
            ->assertRedirect(route('requirements.create'))
            ->assertSessionHasErrors('quantity');

        $this->actingAs($user)
            ->from(route('requirements.create'))
            ->post(route('requirements.store'), $this->validPayload([
                'material_category_id' => $category->id,
                'max_price_per_unit' => -10,
            ]))
            ->assertRedirect(route('requirements.create'))
            ->assertSessionHasErrors('max_price_per_unit');

        $this->assertSame(0, MaterialRequirement::query()->count());
    }

    public function test_invalid_structured_properties_are_rejected(): void
    {
        [$user] = $this->businessUser();

        $this->actingAs($user)
            ->from(route('requirements.create'))
            ->post(route('requirements.store'), $this->validPayload([
                'required_properties' => '{not-json',
            ]))
            ->assertRedirect(route('requirements.create'))
            ->assertSessionHasErrors('required_properties');

        $this->actingAs($user)
            ->from(route('requirements.create'))
            ->post(route('requirements.store'), $this->validPayload([
                'required_properties' => ['A', 'B'],
            ]))
            ->assertRedirect(route('requirements.create'))
            ->assertSessionHasErrors('required_properties');

        $this->assertSame(0, MaterialRequirement::query()->count());
    }

    public function test_business_can_update_its_own_requirement(): void
    {
        [$user, $profile] = $this->businessUser();
        $requirement = MaterialRequirement::factory()->create([
            'business_profile_id' => $profile->id,
            'title' => 'Original requirement',
        ]);

        $this->actingAs($user)
            ->put(route('requirements.update', $requirement), $this->validPayload([
                'material_category_id' => $requirement->material_category_id,
                'title' => 'Updated requirement',
                'business_profile_id' => 999,
            ]))
            ->assertRedirect(route('requirements.show', $requirement))
            ->assertSessionHas('success');

        $requirement->refresh();

        $this->assertSame('Updated requirement', $requirement->title);
        $this->assertSame($profile->id, $requirement->business_profile_id);
    }

    public function test_another_business_cannot_update_or_cancel_a_requirement(): void
    {
        [$owner, $ownerProfile] = $this->businessUser();
        [$other] = $this->businessUser();

        $requirement = MaterialRequirement::factory()->create([
            'business_profile_id' => $ownerProfile->id,
            'title' => 'Owner requirement',
        ]);

        $this->actingAs($other)
            ->put(route('requirements.update', $requirement), $this->validPayload([
                'material_category_id' => $requirement->material_category_id,
                'title' => 'Hijacked requirement',
            ]))
            ->assertNotFound();

        $this->actingAs($other)
            ->patch(route('requirements.cancel', $requirement))
            ->assertNotFound();

        $requirement->refresh();

        $this->assertSame('Owner requirement', $requirement->title);
        $this->assertSame('active', $requirement->status);
        $this->assertTrue($owner->is($requirement->businessProfile->user));
    }

    public function test_cancellation_updates_status_without_deleting_the_record(): void
    {
        [$user, $profile] = $this->businessUser();
        $requirement = MaterialRequirement::factory()->create([
            'business_profile_id' => $profile->id,
        ]);

        $this->actingAs($user)
            ->patch(route('requirements.cancel', $requirement))
            ->assertRedirect(route('requirements.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('material_requirements', [
            'id' => $requirement->id,
            'status' => 'cancelled',
        ]);

        $this->actingAs($user)
            ->patch(route('requirements.cancel', $requirement))
            ->assertRedirect(route('requirements.show', $requirement))
            ->assertSessionHas('success');

        $this->assertSame(1, MaterialRequirement::query()->count());
    }

    public function test_search_filters_and_pagination_work(): void
    {
        [$user, $profile] = $this->businessUser();
        $textiles = MaterialCategory::factory()->create(['name' => 'Textiles']);
        $metals = MaterialCategory::factory()->create(['name' => 'Metals']);

        MaterialRequirement::factory()->create([
            'business_profile_id' => $profile->id,
            'material_category_id' => $textiles->id,
            'title' => 'Need white cotton',
            'material_name' => 'Cotton',
            'description' => 'Looking for surplus fabric',
            'status' => 'active',
        ]);

        MaterialRequirement::factory()->create([
            'business_profile_id' => $profile->id,
            'material_category_id' => $metals->id,
            'title' => 'Need steel sheets',
            'material_name' => 'Steel',
            'description' => 'Workshop restock',
            'status' => 'fulfilled',
        ]);

        foreach (range(1, 11) as $index) {
            MaterialRequirement::factory()->create([
                'business_profile_id' => $profile->id,
                'material_category_id' => $textiles->id,
                'title' => 'Paged requirement '.$index,
                'status' => 'active',
            ]);
        }

        $this->actingAs($user)
            ->get(route('requirements.index', ['search' => 'cotton']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('requirements.data', 1)
                ->where('requirements.data.0.title', 'Need white cotton')
                ->where('filters.search', 'cotton')
                ->where('counts.total', 13)
            );

        $this->actingAs($user)
            ->get(route('requirements.index', ['status' => 'fulfilled']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('requirements.data', 1)
                ->where('requirements.data.0.title', 'Need steel sheets')
            );

        $this->actingAs($user)
            ->get(route('requirements.index', ['category' => $metals->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('requirements.data', 1)
                ->where('requirements.data.0.material_category.name', 'Metals')
            );

        $this->actingAs($user)
            ->get(route('requirements.index', ['search' => 'Paged', 'page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('requirements.current_page', 2)
                ->where('filters.search', 'Paged')
                ->has('requirements.data', 1)
            );

        $this->actingAs($user)
            ->get(route('requirements.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('requirements.per_page', 10)
                ->where('requirements.last_page', 2)
                ->where('counts.total', 13)
                ->where('counts.active', 12)
            );
    }

    public function test_incomplete_business_profile_cannot_access_requirement_functionality(): void
    {
        $user = User::factory()->create();
        $user->assignRole('business');

        $this->actingAs($user)
            ->get(route('requirements.index'))
            ->assertRedirect(route('business-profile.edit'));

        $this->actingAs($user)
            ->get(route('requirements.create'))
            ->assertRedirect(route('business-profile.edit'));
    }

    public function test_empty_category_and_requirement_states_work(): void
    {
        [$user] = $this->businessUser();

        $this->actingAs($user)
            ->get(route('requirements.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Requirements/Index')
                ->has('requirements.data', 0)
                ->has('categories', 0)
                ->where('counts.total', 0)
            );

        $this->actingAs($user)
            ->get(route('requirements.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Requirements/Create')
                ->has('categories', 0)
            );

        $parent = MaterialCategory::factory()->create(['name' => 'Textiles']);
        MaterialCategory::factory()->create([
            'name' => 'Cotton',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($user)
            ->get(route('requirements.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 2)
                ->where('categories.0.name', 'Cotton')
            );
    }

    public function test_dashboard_requirement_counts_are_scoped_to_the_authenticated_business(): void
    {
        [$user, $profile] = $this->businessUser();
        [, $otherProfile] = $this->businessUser();

        MaterialRequirement::factory()->create([
            'business_profile_id' => $profile->id,
            'status' => 'active',
        ]);
        MaterialRequirement::factory()->cancelled()->create([
            'business_profile_id' => $profile->id,
        ]);
        MaterialRequirement::factory()->create([
            'business_profile_id' => $otherProfile->id,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('requirementCounts.active', 1)
                ->where('requirementCounts.total', 2)
            );
    }

    public function test_business_can_upload_requirement_featured_and_gallery_images(): void
    {
        Storage::fake('public');

        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $this->actingAs($user)
            ->post(route('requirements.store'), $this->validPayload([
                'material_category_id' => $category->id,
                'featured_image' => UploadedFile::fake()->image('featured.webp'),
                'gallery_images' => [
                    UploadedFile::fake()->image('gallery.jpg'),
                ],
            ]))
            ->assertSessionHas('success');

        $requirement = MaterialRequirement::query()->first();

        $this->assertNotNull($requirement);
        $this->assertNotNull($requirement->featured_image_path);
        $this->assertCount(1, $requirement->gallery_images);
        Storage::disk('public')->assertExists($requirement->featured_image_path);
        Storage::disk('public')->assertExists($requirement->gallery_images[0]);

        $this->actingAs($user)
            ->get(route('requirements.show', $requirement))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('requirement.featured_image_url', $requirement->featured_image_url)
                ->has('requirement.gallery_image_urls', 1)
            );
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
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Need cotton fabric',
            'description' => 'Looking for surplus cotton for production.',
            'material_name' => 'Cotton fabric',
            'required_properties' => ['grade' => 'A'],
            'quantity' => 80,
            'unit' => 'kg',
            'max_price_per_unit' => 300,
            'currency' => 'PKR',
            'acceptable_conditions' => ['Good', 'Fair'],
            'exchange_accepted' => true,
            'city' => 'Lahore',
            'country_code' => 'PK',
            'maximum_distance_km' => 50,
            'needed_by' => now()->addWeeks(2)->toDateString(),
            'status' => 'active',
        ], $overrides);
    }
}
