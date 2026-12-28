<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MaterialListingSeeder extends Seeder
{
    /**
     * Sample seller accounts used to publish marketplace inventory.
     *
     * @var list<array{
     *     email: string,
     *     name: string,
     *     business_name: string,
     *     business_type: string,
     *     description: string,
     *     phone: string,
     *     address: string,
     *     city: string,
     *     latitude: float,
     *     longitude: float
     * }>
     */
    private const SAMPLE_SELLERS = [
        [
            'email' => 'seller.lahore.plastics@remat.example',
            'name' => 'Indus Polymer Recyclers',
            'business_name' => 'Indus Polymer Recyclers',
            'business_type' => 'Recycler',
            'description' => 'Post-industrial plastic flake and regrind supplier in Lahore.',
            'phone' => '03001110001',
            'address' => 'Sundar Industrial Estate, Lahore',
            'city' => 'Lahore',
            'latitude' => 31.5203700,
            'longitude' => 74.3587490,
        ],
        [
            'email' => 'seller.faisalabad.textiles@remat.example',
            'name' => 'Chenab Fabric Mills',
            'business_name' => 'Chenab Fabric Mills',
            'business_type' => 'Manufacturer',
            'description' => 'Woven fabric mill offering surplus rolls and cutting waste.',
            'phone' => '03001110002',
            'address' => 'Millat Road, Faisalabad',
            'city' => 'Faisalabad',
            'latitude' => 31.4503660,
            'longitude' => 73.1349600,
        ],
        [
            'email' => 'seller.sialkot.leather@remat.example',
            'name' => 'Sialkot Leather Works',
            'business_name' => 'Sialkot Leather Works',
            'business_type' => 'Manufacturer',
            'description' => 'Leather goods producer with surplus hides and offcuts.',
            'phone' => '03001110003',
            'address' => 'Small Industrial Estate, Sialkot',
            'city' => 'Sialkot',
            'latitude' => 32.4944990,
            'longitude' => 74.5228920,
        ],
        [
            'email' => 'seller.islamabad.packaging@remat.example',
            'name' => 'Capital Pack Solutions',
            'business_name' => 'Capital Pack Solutions',
            'business_type' => 'Distributor',
            'description' => 'Packaging supplier with surplus cardboard, paper, and pallets.',
            'phone' => '03001110004',
            'address' => 'I-9 Industrial Area, Islamabad',
            'city' => 'Islamabad',
            'latitude' => 33.6844220,
            'longitude' => 73.0478820,
        ],
    ];

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(MaterialCategorySeeder::class);

        $categories = MaterialCategory::query()->pluck('id', 'slug');

        foreach (self::SAMPLE_SELLERS as $seller) {
            $profile = $this->sampleSellerProfile($seller);
            $this->seedListingsForProfile($profile, $categories, $this->listingsForSampleSeller($seller['email']));
        }

        $existingProfiles = BusinessProfile::query()
            ->whereNotNull('business_name')
            ->where('business_name', '!=', '')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->whereDoesntHave('user', function ($query): void {
                $query->whereIn('email', array_column(self::SAMPLE_SELLERS, 'email'));
            })
            ->get();

        foreach ($existingProfiles as $profile) {
            if ($profile->materialListings()->exists()) {
                continue;
            }

            $this->seedListingsForProfile($profile, $categories, $this->starterListingsForExistingBusiness($profile));
        }
    }

    /**
     * @param  array{
     *     email: string,
     *     name: string,
     *     business_name: string,
     *     business_type: string,
     *     description: string,
     *     phone: string,
     *     address: string,
     *     city: string,
     *     latitude: float,
     *     longitude: float
     * }  $seller
     */
    private function sampleSellerProfile(array $seller): BusinessProfile
    {
        $user = User::query()->firstOrCreate(
            ['email' => $seller['email']],
            [
                'name' => $seller['name'],
                'email_verified_at' => now(),
                'password' => $this->samplePassword(),
            ],
        );

        if (! $user->hasRole('business')) {
            $user->assignRole('business');
        }

        return BusinessProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'business_name' => $seller['business_name'],
                'business_type' => $seller['business_type'],
                'description' => $seller['description'],
                'phone' => $seller['phone'],
                'address' => $seller['address'],
                'city' => $seller['city'],
                'country_code' => 'PK',
                'latitude' => $seller['latitude'],
                'longitude' => $seller['longitude'],
            ],
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<string, int>  $categories
     * @param  list<array<string, mixed>>  $listings
     */
    private function seedListingsForProfile(BusinessProfile $profile, $categories, array $listings): void
    {
        foreach ($listings as $listing) {
            $categorySlug = $listing['category_slug'];
            unset($listing['category_slug']);

            MaterialListing::query()->firstOrCreate(
                [
                    'business_profile_id' => $profile->id,
                    'title' => $listing['title'],
                ],
                [
                    ...$listing,
                    'material_category_id' => $categories[$categorySlug],
                    'country_code' => 'PK',
                    'currency' => 'PKR',
                    'city' => $listing['city'] ?? $profile->city,
                    'address' => $listing['address'] ?? $profile->address,
                    'latitude' => $listing['latitude'] ?? $profile->latitude,
                    'longitude' => $listing['longitude'] ?? $profile->longitude,
                    'available_from' => now()->toDateString(),
                    'available_until' => now()->addMonths(3)->toDateString(),
                    'status' => 'active',
                ],
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listingsForSampleSeller(string $email): array
    {
        return match ($email) {
            'seller.lahore.plastics@remat.example' => [
                [
                    'category_slug' => 'hdpe',
                    'title' => 'Washed HDPE drum regrind',
                    'description' => 'Clean HDPE regrind from used industrial drums. Suitable for injection moulding of non-food crates and bins.',
                    'material_name' => 'HDPE regrind',
                    'material_properties' => ['form' => 'regrind', 'color' => 'natural', 'washed' => true],
                    'quantity' => 4200,
                    'unit' => 'kg',
                    'condition' => 'Good',
                    'price_per_unit' => 185,
                    'exchange_allowed' => true,
                    'minimum_order_quantity' => 250,
                ],
                [
                    'category_slug' => 'pet',
                    'title' => 'Clear PET bottle flakes',
                    'description' => 'Hot-washed clear PET flakes from post-industrial bottle scrap. Low PVC contamination.',
                    'material_name' => 'PET flakes',
                    'material_properties' => ['form' => 'flakes', 'color' => 'clear', 'washed' => true],
                    'quantity' => 6800,
                    'unit' => 'kg',
                    'condition' => 'Good',
                    'price_per_unit' => 210,
                    'exchange_allowed' => false,
                    'minimum_order_quantity' => 500,
                ],
                [
                    'category_slug' => 'polypropylene',
                    'title' => 'PP woven sack production scrap',
                    'description' => 'Clean polypropylene woven sack offcuts from bag conversion. Baled and ready for reprocessing.',
                    'material_name' => 'PP woven scrap',
                    'material_properties' => ['form' => 'baled scrap', 'color' => 'white'],
                    'quantity' => 3100,
                    'unit' => 'kg',
                    'condition' => 'Fair',
                    'price_per_unit' => 95,
                    'exchange_allowed' => true,
                    'minimum_order_quantity' => 200,
                ],
            ],
            'seller.faisalabad.textiles@remat.example' => [
                [
                    'category_slug' => 'cotton',
                    'title' => 'Surplus cotton greige fabric rolls',
                    'description' => 'Unused cotton greige fabric leftover from a cancelled export order. 58 inch width, plain weave.',
                    'material_name' => 'Cotton greige fabric',
                    'material_properties' => ['width_in' => 58, 'weave' => 'plain', 'gsm' => 140],
                    'quantity' => 2400,
                    'unit' => 'm',
                    'condition' => 'New',
                    'price_per_unit' => 320,
                    'exchange_allowed' => false,
                    'minimum_order_quantity' => 100,
                ],
                [
                    'category_slug' => 'denim',
                    'title' => 'Indigo denim cutting remnants',
                    'description' => 'Sorted indigo denim remnants from garment cutting. Mixed panel sizes, suitable for recycling or craft use.',
                    'material_name' => 'Denim remnants',
                    'material_properties' => ['color' => 'indigo', 'weight' => '12 oz'],
                    'quantity' => 1800,
                    'unit' => 'kg',
                    'condition' => 'Good',
                    'price_per_unit' => 140,
                    'exchange_allowed' => true,
                    'minimum_order_quantity' => 50,
                ],
                [
                    'category_slug' => 'yarn-and-thread',
                    'title' => 'Polyester sewing thread cones',
                    'description' => 'Unused polyester sewing thread cones in mixed colours. Original cartons, mill overstock.',
                    'material_name' => 'Polyester sewing thread',
                    'material_properties' => ['ticket' => '40/2', 'form' => 'cones'],
                    'quantity' => 860,
                    'unit' => 'kg',
                    'condition' => 'New',
                    'price_per_unit' => 410,
                    'exchange_allowed' => false,
                    'minimum_order_quantity' => 20,
                ],
            ],
            'seller.sialkot.leather@remat.example' => [
                [
                    'category_slug' => 'leather-offcuts',
                    'title' => 'Chrome-tanned leather offcuts',
                    'description' => 'Sorted chrome-tanned cow leather offcuts from glove and sports goods cutting. Suitable for small leather goods.',
                    'material_name' => 'Leather offcuts',
                    'material_properties' => ['tannage' => 'chrome', 'origin' => 'cowhide'],
                    'quantity' => 950,
                    'unit' => 'kg',
                    'condition' => 'Good',
                    'price_per_unit' => 260,
                    'exchange_allowed' => true,
                    'minimum_order_quantity' => 25,
                ],
                [
                    'category_slug' => 'leather',
                    'title' => 'Buffalo leather split remnants',
                    'description' => 'Buffalo split leather remnants in mixed thicknesses. Dry stored and free of mould.',
                    'material_name' => 'Buffalo leather splits',
                    'material_properties' => ['origin' => 'buffalo', 'form' => 'splits'],
                    'quantity' => 620,
                    'unit' => 'kg',
                    'condition' => 'Fair',
                    'price_per_unit' => 175,
                    'exchange_allowed' => false,
                    'minimum_order_quantity' => 20,
                ],
                [
                    'category_slug' => 'steel',
                    'title' => 'Stainless steel sheet offcuts',
                    'description' => '304 stainless steel sheet offcuts from instrument manufacturing. Mixed sizes, clean and dry.',
                    'material_name' => 'Stainless steel offcuts',
                    'material_properties' => ['grade' => '304', 'form' => 'sheet offcuts'],
                    'quantity' => 1400,
                    'unit' => 'kg',
                    'condition' => 'Good',
                    'price_per_unit' => 390,
                    'exchange_allowed' => true,
                    'minimum_order_quantity' => 50,
                ],
            ],
            'seller.islamabad.packaging@remat.example' => [
                [
                    'category_slug' => 'cardboard',
                    'title' => 'Unused corrugated carton sheets',
                    'description' => 'Unused 5-ply corrugated sheets leftover from a packaging print run. Flat packed and dry.',
                    'material_name' => 'Corrugated cardboard sheets',
                    'material_properties' => ['ply' => 5, 'flute' => 'B'],
                    'quantity' => 5200,
                    'unit' => 'sheet',
                    'condition' => 'New',
                    'price_per_unit' => 48,
                    'exchange_allowed' => false,
                    'minimum_order_quantity' => 200,
                ],
                [
                    'category_slug' => 'paper',
                    'title' => 'Kraft paper roll surplus',
                    'description' => 'Surplus kraft paper rolls from wrapping operations. 80 gsm, unused mill stock.',
                    'material_name' => 'Kraft paper',
                    'material_properties' => ['gsm' => 80, 'form' => 'rolls'],
                    'quantity' => 36,
                    'unit' => 'roll',
                    'condition' => 'New',
                    'price_per_unit' => 4200,
                    'exchange_allowed' => true,
                    'minimum_order_quantity' => 2,
                ],
                [
                    'category_slug' => 'pallets',
                    'title' => 'Used wooden export pallets',
                    'description' => 'Standard 1200x1000 mm wooden pallets, structurally sound, available for reuse.',
                    'material_name' => 'Wooden pallets',
                    'material_properties' => ['size_mm' => '1200x1000', 'heat_treated' => true],
                    'quantity' => 280,
                    'unit' => 'piece',
                    'condition' => 'Good',
                    'price_per_unit' => 650,
                    'exchange_allowed' => true,
                    'minimum_order_quantity' => 10,
                ],
            ],
            default => [],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function starterListingsForExistingBusiness(BusinessProfile $profile): array
    {
        $city = $profile->city;

        return [
            [
                'category_slug' => 'yarn-and-thread',
                'title' => 'Surplus cotton yarn cones',
                'description' => 'Unused cotton yarn cones leftover from a completed production lot. Stored dry in original cartons.',
                'material_name' => 'Cotton yarn',
                'material_properties' => ['count' => '30s', 'form' => 'cones'],
                'quantity' => 750,
                'unit' => 'kg',
                'condition' => 'New',
                'price_per_unit' => 480,
                'exchange_allowed' => false,
                'minimum_order_quantity' => 25,
                'city' => $city,
            ],
            [
                'category_slug' => 'denim',
                'title' => 'Indigo denim fabric remnants',
                'description' => 'Sorted denim remnants from garment cutting. Mixed panel sizes, suitable for recycling or reuse.',
                'material_name' => 'Denim remnants',
                'material_properties' => ['color' => 'indigo', 'weight' => '11 oz'],
                'quantity' => 1200,
                'unit' => 'kg',
                'condition' => 'Good',
                'price_per_unit' => 155,
                'exchange_allowed' => true,
                'minimum_order_quantity' => 40,
                'city' => $city,
            ],
            [
                'category_slug' => 'polyester',
                'title' => 'Polyester fabric roll surplus',
                'description' => 'Unused polyester fabric rolls from a cancelled order. Consistent shade and width.',
                'material_name' => 'Polyester fabric',
                'material_properties' => ['width_in' => 60, 'gsm' => 120],
                'quantity' => 1800,
                'unit' => 'm',
                'condition' => 'New',
                'price_per_unit' => 210,
                'exchange_allowed' => false,
                'minimum_order_quantity' => 80,
                'city' => $city,
            ],
            [
                'category_slug' => 'cardboard',
                'title' => 'Kraft cardboard cores',
                'description' => 'Clean kraft cardboard cores recovered from fabric and paper rolls. Suitable for reuse or recycling.',
                'material_name' => 'Cardboard cores',
                'material_properties' => ['form' => 'cores', 'condition_note' => 'clean'],
                'quantity' => 640,
                'unit' => 'piece',
                'condition' => 'Good',
                'price_per_unit' => 35,
                'exchange_allowed' => true,
                'minimum_order_quantity' => 50,
                'city' => $city,
            ],
            [
                'category_slug' => 'cotton',
                'title' => 'Cotton cutting waste bales',
                'description' => 'Baled cotton cutting waste from garment production. Sorted, dry, and ready for recycling.',
                'material_name' => 'Cotton cutting waste',
                'material_properties' => ['form' => 'bales', 'fiber' => 'cotton'],
                'quantity' => 2600,
                'unit' => 'kg',
                'condition' => 'Fair',
                'price_per_unit' => 85,
                'exchange_allowed' => true,
                'minimum_order_quantity' => 200,
                'city' => $city,
            ],
        ];
    }

    private function samplePassword(): string
    {
        $configured = env('SEED_SAMPLE_PASSWORD');

        if (filled($configured)) {
            return (string) $configured;
        }

        if (app()->environment(['local', 'testing'])) {
            return 'password';
        }

        return Str::password(32);
    }
}
