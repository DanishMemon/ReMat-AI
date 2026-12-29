<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BusinessProfileShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_authenticated_business_can_view_another_business_profile(): void
    {
        [$user] = $this->businessUser();
        [$seller, $sellerProfile] = $this->businessUser();

        $this->actingAs($user)
            ->get(route('businesses.show', $sellerProfile))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BusinessProfile/Show')
                ->where('profile.id', $sellerProfile->id)
                ->where('profile.business_name', $sellerProfile->business_name)
                ->where('profile.phone', $sellerProfile->phone)
                ->where('profile.email', $seller->email)
                ->where('profile.is_own', false)
            );
    }

    public function test_business_can_view_its_own_profile_page(): void
    {
        [$user, $profile] = $this->businessUser();

        $this->actingAs($user)
            ->get(route('businesses.show', $profile))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BusinessProfile/Show')
                ->where('profile.id', $profile->id)
                ->where('profile.is_own', true)
            );
    }

    public function test_guest_is_redirected_from_business_profile_view(): void
    {
        [, $profile] = $this->businessUser();

        $this->get(route('businesses.show', $profile))
            ->assertRedirect(route('login'));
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
