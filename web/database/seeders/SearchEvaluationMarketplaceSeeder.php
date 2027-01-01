<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialRequirement;
use App\Models\User;
use App\Support\ListingEmbedder;
use App\Support\SearchEvaluationDataset;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SearchEvaluationMarketplaceSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * One seller per city used by the 500-listing evaluation corpus.
     *
     * @var array<string, array{email: string, name: string, business_name: string, address: string, latitude: float, longitude: float}>
     */
    public const SELLERS = [
        'Lahore' => [
            'email' => 'seller.lahore.surplus@remat.example',
            'name' => 'Lahore Surplus Traders',
            'business_name' => 'Lahore Surplus Traders',
            'address' => 'Sundar Industrial Estate, Lahore',
            'latitude' => 31.5203700,
            'longitude' => 74.3587490,
        ],
        'Karachi' => [
            'email' => 'seller.karachi.surplus@remat.example',
            'name' => 'Karachi Surplus Traders',
            'business_name' => 'Karachi Surplus Traders',
            'address' => 'SITE Area, Karachi',
            'latitude' => 24.8607350,
            'longitude' => 67.0011370,
        ],
        'Faisalabad' => [
            'email' => 'seller.faisalabad.surplus@remat.example',
            'name' => 'Faisalabad Surplus Traders',
            'business_name' => 'Faisalabad Surplus Traders',
            'address' => 'Small Industrial Estate, Faisalabad',
            'latitude' => 31.4503660,
            'longitude' => 73.1349600,
        ],
        'Islamabad' => [
            'email' => 'seller.islamabad.surplus@remat.example',
            'name' => 'Islamabad Surplus Traders',
            'business_name' => 'Islamabad Surplus Traders',
            'address' => 'I-9 Industrial Area, Islamabad',
            'latitude' => 33.6844220,
            'longitude' => 73.0478820,
        ],
        'Multan' => [
            'email' => 'seller.multan.surplus@remat.example',
            'name' => 'Multan Surplus Traders',
            'business_name' => 'Multan Surplus Traders',
            'address' => 'Industrial Estate Phase 2, Multan',
            'latitude' => 30.1575000,
            'longitude' => 71.5249000,
        ],
        'Sialkot' => [
            'email' => 'seller.sialkot.surplus@remat.example',
            'name' => 'Sialkot Surplus Traders',
            'business_name' => 'Sialkot Surplus Traders',
            'address' => 'Small Industrial Estate, Sialkot',
            'latitude' => 32.4945000,
            'longitude' => 74.5229000,
        ],
        'Hyderabad' => [
            'email' => 'seller.hyderabad.surplus@remat.example',
            'name' => 'Hyderabad Surplus Traders',
            'business_name' => 'Hyderabad Surplus Traders',
            'address' => 'SITE Area, Hyderabad',
            'latitude' => 25.3960000,
            'longitude' => 68.3578000,
        ],
        'Peshawar' => [
            'email' => 'seller.peshawar.surplus@remat.example',
            'name' => 'Peshawar Surplus Traders',
            'business_name' => 'Peshawar Surplus Traders',
            'address' => 'Hayatabad Industrial Estate, Peshawar',
            'latitude' => 34.0151000,
            'longitude' => 71.5249000,
        ],
        'Gujranwala' => [
            'email' => 'seller.gujranwala.surplus@remat.example',
            'name' => 'Gujranwala Surplus Traders',
            'business_name' => 'Gujranwala Surplus Traders',
            'address' => 'Small Industrial Estate, Gujranwala',
            'latitude' => 32.1877000,
            'longitude' => 74.1945000,
        ],
        'Quetta' => [
            'email' => 'seller.quetta.surplus@remat.example',
            'name' => 'Quetta Surplus Traders',
            'business_name' => 'Quetta Surplus Traders',
            'address' => 'Industrial Estate, Quetta',
            'latitude' => 30.1798000,
            'longitude' => 66.9750000,
        ],
    ];

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(MaterialCategorySeeder::class);

        $this->removeMarketplaceRecords();
        $profiles = $this->createCitySellers();
        $this->createListings($profiles);

        $metrics = app(ListingEmbedder::class)->backfill();

        if ($metrics['failed'] > 0 || MaterialListing::query()->whereNull('embedding')->exists()) {
            throw new \RuntimeException('Embedding failed for one or more marketplace listings.');
        }

        $this->command?->info('Marketplace now has '.MaterialListing::query()->count().' listings from the search evaluation corpus.');
    }

    private function removeMarketplaceRecords(): void
    {
        foreach (MaterialListing::query()->get(['id', 'featured_image_path', 'gallery_images']) as $listing) {
            $this->deleteImages($listing->featured_image_path, $listing->gallery_images);
        }

        foreach (MaterialRequirement::query()->get(['id', 'featured_image_path', 'gallery_images']) as $requirement) {
            $this->deleteImages($requirement->featured_image_path, $requirement->gallery_images);
        }

        DB::table('material_match_feedback')->delete();
        MaterialMatch::query()->delete();
        MaterialRequirement::query()->delete();
        MaterialListing::query()->delete();

        $adminIds = User::role('admin')->pluck('id');
        User::query()
            ->when($adminIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $adminIds))
            ->delete();
    }

    /**
     * @return array<string, BusinessProfile>
     */
    private function createCitySellers(): array
    {
        $profiles = [];

        foreach (self::SELLERS as $city => $seller) {
            $user = User::query()->create([
                'name' => $seller['name'],
                'email' => $seller['email'],
                'password' => $this->samplePassword(),
                'email_verified_at' => now(),
            ]);
            $user->assignRole('business');

            $profiles[$city] = BusinessProfile::query()->create([
                'user_id' => $user->id,
                'business_name' => $seller['business_name'],
                'business_type' => 'Trader',
                'description' => $seller['business_name'].' lists surplus materials in '.$city.'.',
                'phone' => '0300'.str_pad((string) (count($profiles) + 1), 7, '0', STR_PAD_LEFT),
                'address' => $seller['address'],
                'city' => $city,
                'country_code' => 'PK',
                'latitude' => $seller['latitude'],
                'longitude' => $seller['longitude'],
            ]);
        }

        return $profiles;
    }

    /**
     * @param  array<string, BusinessProfile>  $profiles
     */
    private function createListings(array $profiles): void
    {
        $categories = MaterialCategory::query()->pluck('id', 'slug');

        foreach (SearchEvaluationDataset::make()['listings'] as $listing) {
            $city = (string) $listing['city'];
            $profile = $profiles[$city] ?? null;

            if ($profile === null) {
                throw new \RuntimeException('No seller is configured for city '.$city.'.');
            }

            $categoryId = $categories[$listing['category_slug']] ?? null;

            if ($categoryId === null) {
                throw new \RuntimeException('Missing category '.$listing['category_slug'].'.');
            }

            MaterialListing::query()->create([
                'business_profile_id' => $profile->id,
                'material_category_id' => $categoryId,
                'title' => $listing['title'],
                'description' => $listing['description'],
                'material_name' => $listing['material_name'],
                'quantity' => $listing['quantity'],
                'unit' => $listing['unit'],
                'condition' => $listing['condition'],
                'price_per_unit' => $listing['price_per_unit'],
                'currency' => 'PKR',
                'exchange_allowed' => false,
                'city' => $city,
                'country_code' => 'PK',
                'address' => $profile->address,
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                'available_from' => now()->toDateString(),
                'available_until' => now()->addMonth()->toDateString(),
                'status' => 'active',
            ]);
        }
    }

    /**
     * @param  list<string>|null  $gallery
     */
    private function deleteImages(?string $featured, ?array $gallery): void
    {
        $paths = array_values(array_filter([
            $featured,
            ...($gallery ?? []),
        ]));

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }

    private function samplePassword(): string
    {
        if (app()->environment(['local', 'testing'])) {
            return 'password';
        }

        return Str::password(32);
    }
}
