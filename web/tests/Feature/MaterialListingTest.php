<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaterialListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_authenticated_business_can_view_its_own_listings(): void
    {
        [$user, $profile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'title' => 'Owned cotton rolls',
        ]);

        $this->actingAs($user)
            ->get(route('materials.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Index')
                ->has('listings.data', 1)
                ->where('listings.data.0.id', $listing->id)
                ->where('listings.data.0.matches_count', 0)
                ->where('counts.total', 1)
                ->where('counts.active', 1)
            );

        $this->actingAs($user)
            ->get(route('materials.show', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Show')
                ->where('listing.id', $listing->id)
                ->where('listing.matches_count', 0)
            );

        $this->actingAs($user)
            ->get(route('materials.edit', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Edit')
                ->where('listing.id', $listing->id)
                ->has('listing.condition')
                ->has('listing.minimum_order_quantity')
                ->has('listing.exchange_allowed')
                ->has('listing.material_properties')
                ->has('listing.available_from')
                ->has('listing.address')
            );
    }

    public function test_business_cannot_access_another_business_listing(): void
    {
        [$owner, $ownerProfile] = $this->businessUser();
        [$other] = $this->businessUser();

        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $ownerProfile->id,
        ]);

        $this->actingAs($other)
            ->get(route('materials.show', $listing))
            ->assertNotFound();

        $this->actingAs($other)
            ->get(route('materials.edit', $listing))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('materials.index'))
            ->assertOk();
    }

    public function test_business_can_create_a_valid_listing(): void
    {
        [$user, $profile] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $response = $this->actingAs($user)->post(route('materials.store'), $this->validPayload([
            'material_category_id' => $category->id,
            'business_profile_id' => 999,
        ]));

        $listing = MaterialListing::query()->first();

        $this->assertNotNull($listing);
        $response->assertRedirect(route('materials.show', $listing));
        $response->assertSessionHas('success');

        $this->assertSame($profile->id, $listing->business_profile_id);
        $this->assertSame('Surplus cotton fabric', $listing->title);
        $this->assertSame('active', $listing->status);
        $this->assertSame('PKR', $listing->currency);
    }

    public function test_business_can_create_a_listing_with_only_the_simplified_fields(): void
    {
        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $this->actingAs($user)
            ->post(route('materials.store'), [
                'material_category_id' => $category->id,
                'title' => 'Surplus cotton rolls',
                'description' => 'Clean cotton fabric leftover from production.',
                'material_name' => 'Cotton fabric',
                'quantity' => 50,
                'unit' => 'kg',
                'city' => 'Karachi',
            ])
            ->assertSessionHas('success');

        $listing = MaterialListing::query()->first();

        $this->assertNotNull($listing);
        $this->assertSame('PKR', $listing->currency);
        $this->assertSame('PK', $listing->country_code);
        $this->assertNull($listing->price_per_unit);
    }

    public function test_invalid_quantities_and_prices_are_rejected(): void
    {
        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $this->actingAs($user)
            ->from(route('materials.create'))
            ->post(route('materials.store'), $this->validPayload([
                'material_category_id' => $category->id,
                'quantity' => 0,
            ]))
            ->assertRedirect(route('materials.create'))
            ->assertSessionHasErrors('quantity');

        $this->actingAs($user)
            ->from(route('materials.create'))
            ->post(route('materials.store'), $this->validPayload([
                'material_category_id' => $category->id,
                'price_per_unit' => -5,
            ]))
            ->assertRedirect(route('materials.create'))
            ->assertSessionHasErrors('price_per_unit');

        $this->assertSame(0, MaterialListing::query()->count());
    }

    public function test_business_can_update_its_own_listing(): void
    {
        [$user, $profile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'title' => 'Original title',
        ]);

        $this->actingAs($user)
            ->put(route('materials.update', $listing), $this->validPayload([
                'material_category_id' => $listing->material_category_id,
                'title' => 'Updated title',
                'business_profile_id' => 999,
            ]))
            ->assertRedirect(route('materials.show', $listing))
            ->assertSessionHas('success');

        $listing->refresh();

        $this->assertSame('Updated title', $listing->title);
        $this->assertSame($profile->id, $listing->business_profile_id);
        $this->assertSame('Good', $listing->condition);
        $this->assertSame('10.000', (string) $listing->minimum_order_quantity);
        $this->assertFalse($listing->exchange_allowed);
        $this->assertSame(['grade' => 'A'], $listing->material_properties);
    }

    public function test_another_business_cannot_update_or_archive_a_listing(): void
    {
        [$owner, $ownerProfile] = $this->businessUser();
        [$other] = $this->businessUser();

        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $ownerProfile->id,
            'title' => 'Owner listing',
        ]);

        $this->actingAs($other)
            ->put(route('materials.update', $listing), $this->validPayload([
                'material_category_id' => $listing->material_category_id,
                'title' => 'Hijacked title',
            ]))
            ->assertNotFound();

        $this->actingAs($other)
            ->patch(route('materials.archive', $listing))
            ->assertNotFound();

        $listing->refresh();

        $this->assertSame('Owner listing', $listing->title);
        $this->assertSame('active', $listing->status);
        $this->assertTrue($owner->is($listing->businessProfile->user));
    }

    public function test_archiving_updates_status_without_deleting_the_record(): void
    {
        [$user, $profile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
        ]);

        $this->actingAs($user)
            ->patch(route('materials.archive', $listing))
            ->assertRedirect(route('materials.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('material_listings', [
            'id' => $listing->id,
            'status' => 'archived',
        ]);

        $this->actingAs($user)
            ->patch(route('materials.archive', $listing))
            ->assertRedirect(route('materials.show', $listing))
            ->assertSessionHas('success');

        $this->assertSame(1, MaterialListing::query()->count());
    }

    public function test_search_filters_and_pagination_work(): void
    {
        [$user, $profile] = $this->businessUser();
        $textiles = MaterialCategory::factory()->create(['name' => 'Textiles']);
        $metals = MaterialCategory::factory()->create(['name' => 'Metals']);

        MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'material_category_id' => $textiles->id,
            'title' => 'White cotton rolls',
            'material_name' => 'Cotton',
            'description' => 'Soft surplus fabric',
            'status' => 'active',
        ]);

        MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
            'material_category_id' => $metals->id,
            'title' => 'Steel offcuts',
            'material_name' => 'Steel',
            'description' => 'Machine shop leftovers',
            'status' => 'reserved',
        ]);

        foreach (range(1, 11) as $index) {
            MaterialListing::factory()->create([
                'business_profile_id' => $profile->id,
                'material_category_id' => $textiles->id,
                'title' => 'Paged listing '.$index,
                'status' => 'active',
            ]);
        }

        $this->actingAs($user)
            ->get(route('materials.index', ['search' => 'cotton']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 1)
                ->where('listings.data.0.title', 'White cotton rolls')
                ->where('filters.search', 'cotton')
                ->where('counts.total', 13)
            );

        $this->actingAs($user)
            ->get(route('materials.index', ['status' => 'reserved']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 1)
                ->where('listings.data.0.title', 'Steel offcuts')
            );

        $this->actingAs($user)
            ->get(route('materials.index', ['category' => $metals->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 1)
                ->where('listings.data.0.material_category.name', 'Metals')
            );

        $this->actingAs($user)
            ->get(route('materials.index', ['search' => 'Paged', 'page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('listings.current_page', 2)
                ->where('filters.search', 'Paged')
                ->has('listings.data', 1)
            );

        $this->actingAs($user)
            ->get(route('materials.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('listings.per_page', 10)
                ->where('listings.last_page', 2)
                ->where('counts.total', 13)
                ->where('counts.active', 12)
            );
    }

    public function test_incomplete_business_profile_cannot_access_listing_functionality(): void
    {
        $user = User::factory()->create();
        $user->assignRole('business');

        $this->actingAs($user)
            ->get(route('materials.index'))
            ->assertRedirect(route('business-profile.edit'));

        $this->actingAs($user)
            ->get(route('materials.create'))
            ->assertRedirect(route('business-profile.edit'));
    }

    public function test_category_loading_and_empty_states_work(): void
    {
        [$user] = $this->businessUser();

        $this->actingAs($user)
            ->get(route('materials.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Index')
                ->has('listings.data', 0)
                ->has('categories', 0)
                ->where('counts.total', 0)
            );

        $this->actingAs($user)
            ->get(route('materials.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Create')
                ->has('categories', 0)
            );

        $parent = MaterialCategory::factory()->create(['name' => 'Textiles']);
        MaterialCategory::factory()->create([
            'name' => 'Cotton',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($user)
            ->get(route('materials.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 2)
                ->where('categories.0.name', 'Cotton')
            );
    }

    public function test_business_can_upload_listing_featured_and_gallery_images(): void
    {
        Storage::fake('public');

        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $this->actingAs($user)
            ->post(route('materials.store'), $this->validPayload([
                'material_category_id' => $category->id,
                'featured_image' => UploadedFile::fake()->image('featured.jpg'),
                'gallery_images' => [
                    UploadedFile::fake()->image('gallery-one.jpg'),
                    UploadedFile::fake()->image('gallery-two.png'),
                ],
            ]))
            ->assertSessionHas('success');

        $listing = MaterialListing::query()->first();

        $this->assertNotNull($listing);
        $this->assertNotNull($listing->featured_image_path);
        $this->assertCount(2, $listing->gallery_images);
        Storage::disk('public')->assertExists($listing->featured_image_path);
        Storage::disk('public')->assertExists($listing->gallery_images[0]);
        Storage::disk('public')->assertExists($listing->gallery_images[1]);

        $this->actingAs($user)
            ->get(route('materials.show', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('listing.featured_image_url', $listing->featured_image_url)
                ->has('listing.gallery_image_urls', 2)
            );
    }

    public function test_listing_image_upload_rejects_non_images(): void
    {
        Storage::fake('public');

        [$user] = $this->businessUser();
        $category = MaterialCategory::factory()->create();

        $this->actingAs($user)
            ->from(route('materials.create'))
            ->post(route('materials.store'), $this->validPayload([
                'material_category_id' => $category->id,
                'featured_image' => UploadedFile::fake()->create('notes.pdf', 120, 'application/pdf'),
            ]))
            ->assertRedirect(route('materials.create'))
            ->assertSessionHasErrors('featured_image');
    }

    public function test_business_can_replace_and_remove_listing_images(): void
    {
        Storage::fake('public');

        [$user, $profile] = $this->businessUser();
        $listing = MaterialListing::factory()->create([
            'business_profile_id' => $profile->id,
        ]);

        $featured = UploadedFile::fake()->image('old.jpg')->store('listings/'.$listing->id, 'public');
        $gallery = UploadedFile::fake()->image('keep.jpg')->store('listings/'.$listing->id, 'public');
        $listing->forceFill([
            'featured_image_path' => $featured,
            'gallery_images' => [$gallery],
        ])->save();

        $this->actingAs($user)
            ->put(route('materials.update', $listing), $this->validPayload([
                'material_category_id' => $listing->material_category_id,
                'featured_image' => UploadedFile::fake()->image('new.jpg'),
                'remove_gallery_images' => [$gallery],
            ]))
            ->assertSessionHas('success');

        $listing->refresh();

        $this->assertNotSame($featured, $listing->featured_image_path);
        Storage::disk('public')->assertMissing($featured);
        Storage::disk('public')->assertMissing($gallery);
        Storage::disk('public')->assertExists($listing->featured_image_path);
        $this->assertNull($listing->gallery_images);

        $this->actingAs($user)
            ->put(route('materials.update', $listing), $this->validPayload([
                'material_category_id' => $listing->material_category_id,
                'remove_featured_image' => true,
            ]))
            ->assertSessionHas('success');

        $listing->refresh();

        $this->assertNull($listing->featured_image_path);
    }

    public function test_admin_cannot_access_business_listing_management(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('materials.index'))
            ->assertForbidden();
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
            'title' => 'Surplus cotton fabric',
            'description' => 'Clean surplus cotton rolls available for reuse.',
            'material_name' => 'Cotton fabric',
            'material_properties' => ['grade' => 'A'],
            'quantity' => 120,
            'unit' => 'kg',
            'condition' => 'Good',
            'price_per_unit' => 250,
            'currency' => 'PKR',
            'exchange_allowed' => false,
            'minimum_order_quantity' => 10,
            'city' => 'Lahore',
            'country_code' => 'PK',
            'address' => 'Industrial Area',
            'latitude' => 31.5203700,
            'longitude' => 74.3587490,
            'available_from' => now()->toDateString(),
            'available_until' => now()->addMonth()->toDateString(),
            'status' => 'active',
        ], $overrides);
    }
}
