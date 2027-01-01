<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvaluationCatalogSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Evaluation businesses. Cities are distinct from the original demo sellers
     * so city, price, quantity, and material checks can be measured separately.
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
     *     longitude: float,
     *     specialty: string
     * }>
     */
    public const BUSINESSES = [
        [
            'email' => 'seller.multan.yarn@remat.example',
            'name' => 'Sutlej Yarn House',
            'business_name' => 'Sutlej Yarn House',
            'business_type' => 'Manufacturer',
            'description' => 'Spinning and weaving mill in Multan with surplus yarn, greige fabric, and cutting waste.',
            'phone' => '03001110005',
            'address' => 'Industrial Estate Phase 2, Multan',
            'city' => 'Multan',
            'latitude' => 30.1575000,
            'longitude' => 71.5249000,
            'specialty' => 'textiles',
        ],
        [
            'email' => 'seller.gujranwala.metals@remat.example',
            'name' => 'Punjab Alloy Recyclers',
            'business_name' => 'Punjab Alloy Recyclers',
            'business_type' => 'Recycler',
            'description' => 'Metal yard in Gujranwala handling steel, aluminium, and copper production scrap.',
            'phone' => '03001110006',
            'address' => 'Small Industrial Estate, Gujranwala',
            'city' => 'Gujranwala',
            'latitude' => 32.1877000,
            'longitude' => 74.1945000,
            'specialty' => 'metals',
        ],
        [
            'email' => 'seller.peshawar.leather@remat.example',
            'name' => 'Khyber Hide and Rubber',
            'business_name' => 'Khyber Hide and Rubber',
            'business_type' => 'Manufacturer',
            'description' => 'Peshawar workshop with surplus leather, rubber sheet, and mixed industrial offcuts.',
            'phone' => '03001110007',
            'address' => 'Hayatabad Industrial Estate, Peshawar',
            'city' => 'Peshawar',
            'latitude' => 34.0151000,
            'longitude' => 71.5249000,
            'specialty' => 'leather',
        ],
        [
            'email' => 'seller.hyderabad.packaging@remat.example',
            'name' => 'Mehran Carton Converters',
            'business_name' => 'Mehran Carton Converters',
            'business_type' => 'Distributor',
            'description' => 'Hyderabad packaging converter with surplus kraft paper, cartons, and cores.',
            'phone' => '03001110008',
            'address' => 'SITE Area, Hyderabad',
            'city' => 'Hyderabad',
            'latitude' => 25.3960000,
            'longitude' => 68.3578000,
            'specialty' => 'packaging',
        ],
        [
            'email' => 'seller.quetta.timber@remat.example',
            'name' => 'Bolan Timber Traders',
            'business_name' => 'Bolan Timber Traders',
            'business_type' => 'Distributor',
            'description' => 'Quetta timber yard supplying pallets, crates, and kiln-dried offcuts.',
            'phone' => '03001110009',
            'address' => 'Western Bypass Industrial Area, Quetta',
            'city' => 'Quetta',
            'latitude' => 30.1798000,
            'longitude' => 66.9750000,
            'specialty' => 'wood',
        ],
    ];

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(MaterialCategorySeeder::class);

        $categories = MaterialCategory::query()->pluck('id', 'slug');

        foreach (self::BUSINESSES as $index => $business) {
            $profile = $this->businessProfile($business);
            $this->seedListings($profile, $categories, $this->listingsFor($business, $index));
            $this->seedRequirements($profile, $categories, $this->requirementsFor($business, $index));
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
     *     longitude: float,
     *     specialty: string
     * }  $business
     */
    private function businessProfile(array $business): BusinessProfile
    {
        $user = User::query()->firstOrCreate(
            ['email' => $business['email']],
            [
                'name' => $business['name'],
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
                'business_name' => $business['business_name'],
                'business_type' => $business['business_type'],
                'description' => $business['description'],
                'phone' => $business['phone'],
                'address' => $business['address'],
                'city' => $business['city'],
                'country_code' => 'PK',
                'latitude' => $business['latitude'],
                'longitude' => $business['longitude'],
            ],
        );
    }

    /**
     * @param  Collection<string, int>  $categories
     * @param  list<array<string, mixed>>  $listings
     */
    private function seedListings(BusinessProfile $profile, $categories, array $listings): void
    {
        foreach ($listings as $offset => $listing) {
            $categorySlug = $listing['category_slug'];
            unset($listing['category_slug']);

            $record = MaterialListing::query()->firstOrCreate(
                [
                    'business_profile_id' => $profile->id,
                    'title' => $listing['title'],
                ],
                [
                    ...$listing,
                    'material_category_id' => $categories[$categorySlug],
                    'country_code' => 'PK',
                    'currency' => 'PKR',
                    'city' => $profile->city,
                    'address' => $profile->address,
                    'latitude' => $profile->latitude,
                    'longitude' => $profile->longitude,
                    'available_from' => now()->toDateString(),
                    'available_until' => now()->addMonths(4)->toDateString(),
                    'status' => 'active',
                ],
            );

            $this->attachImages($record, 'listings', $listing['material_name'], $profile->city, $offset < 4);
        }
    }

    /**
     * @param  Collection<string, int>  $categories
     * @param  list<array<string, mixed>>  $requirements
     */
    private function seedRequirements(BusinessProfile $profile, $categories, array $requirements): void
    {
        foreach ($requirements as $offset => $requirement) {
            $categorySlug = $requirement['category_slug'];
            unset($requirement['category_slug']);

            $record = MaterialRequirement::query()->firstOrCreate(
                [
                    'business_profile_id' => $profile->id,
                    'title' => $requirement['title'],
                ],
                [
                    ...$requirement,
                    'material_category_id' => $categories[$categorySlug],
                    'country_code' => 'PK',
                    'currency' => 'PKR',
                    'city' => $requirement['city'] ?? $profile->city,
                    'needed_by' => now()->addWeeks(3 + $offset)->toDateString(),
                    'status' => 'active',
                ],
            );

            $this->attachImages($record, 'requirements', $requirement['material_name'], (string) $record->city, $offset < 2);
        }
    }

    /**
     * @param  array{city: string, specialty: string, business_name: string}  $business
     * @return list<array<string, mixed>>
     */
    private function listingsFor(array $business, int $index): array
    {
        $city = $business['city'];
        $name = $business['business_name'];
        $shift = $index * 7;

        $shared = [
            $this->listing('cotton', "Cotton greige fabric rolls, {$city} mill lot", "Unused cotton greige fabric from {$name} in {$city}. Plain weave, 58 inch width, stored dry on original rolls.", 'Cotton greige fabric', ['width_in' => 58, 'weave' => 'plain', 'gsm' => 140], 1800 + ($shift * 40), 'm', 'New', 290 + ($index * 18), false, 80),
            $this->listing('cotton', "Baled cotton cutting waste, {$city}", "Sorted cotton cutting waste baled at {$name} in {$city}. Dry fibre suitable for recycling or open-end spinning.", 'Cotton cutting waste', ['form' => 'bales', 'fiber' => 'cotton'], 900 + ($index * 350), 'kg', 'Fair', 72 + ($index * 8), true, 150),
            $this->listing('yarn-and-thread', "Cotton yarn cones 30s, {$city}", "Unused 30s cotton yarn cones leftover from a completed lot at {$name}. Original cartons, mixed dye lots labelled.", 'Cotton yarn', ['count' => '30s', 'form' => 'cones'], 420 + ($index * 60), 'kg', 'New', 455 + ($index * 12), false, 25),
            $this->listing('polyester', "Polyester fabric roll surplus, {$city}", "Cancelled-order polyester fabric rolls held by {$name} in {$city}. Consistent shade, 60 inch width.", 'Polyester fabric', ['width_in' => 60, 'gsm' => 120], 1400 + ($index * 90), 'm', 'New', 198 + ($index * 9), false, 70),
            $this->listing('denim', "Indigo denim cutting remnants, {$city}", "Sorted indigo denim remnants from garment cutting at {$name}. Mixed panel sizes for recycling or craft reuse.", 'Denim remnants', ['color' => 'indigo', 'weight' => '12 oz'], 650 + ($index * 80), 'kg', 'Good', 128 + ($index * 6), true, 40),
            $this->listing('yarn-and-thread', "Polyester sewing thread cones, {$city}", "Mill overstock polyester sewing thread cones in mixed colours from {$name} in {$city}.", 'Polyester sewing thread', ['ticket' => '40/2', 'form' => 'cones'], 180 + ($index * 25), 'kg', 'New', 390 + ($index * 10), false, 15),
            $this->listing('pet', "Clear PET bottle flakes, {$city}", "Hot-washed clear PET flakes from post-industrial bottle scrap at {$name}. Low PVC contamination.", 'PET flakes', ['form' => 'flakes', 'color' => 'clear', 'washed' => true], 2200 + ($index * 200), 'kg', 'Good', 205 + ($index * 7), false, 400),
            $this->listing('hdpe', "Washed HDPE drum regrind, {$city}", "Clean HDPE regrind from used industrial drums processed in {$city} by {$name}. Suitable for crates and bins.", 'HDPE regrind', ['form' => 'regrind', 'color' => 'natural', 'washed' => true], 1600 + ($index * 150), 'kg', 'Good', 175 + ($index * 6), true, 200),
            $this->listing('polypropylene', "PP woven sack production scrap, {$city}", "Clean polypropylene woven sack offcuts from bag conversion at {$name}. Baled and ready for reprocessing.", 'PP woven scrap', ['form' => 'baled scrap', 'color' => 'white'], 1100 + ($index * 90), 'kg', 'Fair', 88 + ($index * 5), true, 180),
            $this->listing('steel', "Stainless steel sheet offcuts, {$city}", "304 stainless steel sheet offcuts from fabrication at {$name} in {$city}. Mixed sizes, clean and dry.", 'Stainless steel offcuts', ['grade' => '304', 'form' => 'sheet offcuts'], 780 + ($index * 70), 'kg', 'Good', 365 + ($index * 14), true, 40),
            $this->listing('aluminium', "Aluminium sheet offcuts, {$city}", "Clean aluminium sheet offcuts recovered from panel cutting at {$name}. Mixed gauges, no painted stock.", 'Aluminium offcuts', ['form' => 'sheet offcuts', 'alloy' => '1050'], 540 + ($index * 45), 'kg', 'Good', 410 + ($index * 11), true, 30),
            $this->listing('copper', "Clean copper wire scrap, {$city}", "Stripped copper wire scrap from electrical assembly at {$name} in {$city}. Dry, no burnt insulation.", 'Copper wire scrap', ['form' => 'wire', 'grade' => 'millberry'], 210 + ($index * 20), 'kg', 'Good', 1850 + ($index * 25), false, 20),
            $this->listing('cardboard', "Unused corrugated carton sheets, {$city}", "Unused 5-ply corrugated sheets leftover from a packaging print run at {$name}. Flat packed and dry.", 'Corrugated cardboard sheets', ['ply' => 5, 'flute' => 'B'], 2400 + ($index * 180), 'sheet', 'New', 42 + ($index * 3), false, 150),
            $this->listing('paper', "Kraft paper roll surplus, {$city}", "Surplus kraft paper rolls from wrapping operations at {$name} in {$city}. 80 gsm unused mill stock.", 'Kraft paper', ['gsm' => 80, 'form' => 'rolls'], 18 + ($index * 4), 'roll', 'New', 3900 + ($index * 80), true, 2),
            $this->listing('cardboard', "Kraft cardboard cores, {$city}", "Clean kraft cardboard cores recovered from fabric and paper rolls at {$name}. Suitable for reuse or recycling.", 'Cardboard cores', ['form' => 'cores'], 380 + ($index * 40), 'piece', 'Good', 28 + ($index * 2), true, 40),
            $this->listing('pallets', "Used wooden export pallets, {$city}", "Standard 1200x1000 mm wooden pallets from {$name} in {$city}. Structurally sound and available for reuse.", 'Wooden pallets', ['size_mm' => '1200x1000', 'heat_treated' => true], 90 + ($index * 15), 'piece', 'Good', 620 + ($index * 18), true, 8),
            $this->listing('timber-offcuts', "Kiln-dried timber offcuts, {$city}", "Kiln-dried timber offcuts from crate and furniture cutting at {$name}. Mixed lengths, dry stored.", 'Timber offcuts', ['moisture' => 'kiln-dried', 'form' => 'offcuts'], 1400 + ($index * 110), 'kg', 'Good', 48 + ($index * 4), true, 100),
            $this->listing('leather-offcuts', "Chrome-tanned leather offcuts, {$city}", "Sorted chrome-tanned cow leather offcuts from cutting at {$name} in {$city}. Suitable for small leather goods.", 'Leather offcuts', ['tannage' => 'chrome', 'origin' => 'cowhide'], 260 + ($index * 30), 'kg', 'Good', 245 + ($index * 9), true, 20),
            $this->listing('leather', "Buffalo leather split remnants, {$city}", "Buffalo split leather remnants in mixed thicknesses from {$name}. Dry stored and free of mould.", 'Buffalo leather splits', ['origin' => 'buffalo', 'form' => 'splits'], 180 + ($index * 22), 'kg', 'Fair', 168 + ($index * 7), false, 15),
            $this->listing('rubber-scrap', "Natural rubber sheet scrap, {$city}", "Natural rubber sheet scrap and punch waste from gasket cutting at {$name} in {$city}. Clean, unvulcanised mixed lots labelled.", 'Rubber scrap', ['form' => 'sheet scrap', 'polymer' => 'natural'], 330 + ($index * 28), 'kg', 'Fair', 155 + ($index * 6), true, 25),
        ];

        return $shared;
    }

    /**
     * @param  array{city: string, specialty: string, business_name: string}  $business
     * @return list<array<string, mixed>>
     */
    private function requirementsFor(array $business, int $index): array
    {
        $city = $business['city'];
        $name = $business['business_name'];
        $targetCities = ['Multan', 'Gujranwala', 'Peshawar', 'Hyderabad', 'Quetta', 'Karachi', 'Lahore', 'Faisalabad'];
        $needCity = $targetCities[($index + 2) % count($targetCities)];

        return [
            $this->requirement('cotton', "Need cotton cutting waste for recycling, {$city}", "{$name} needs baled cotton cutting waste for recycling trials. Prefer dry sorted fibre.", 'Cotton cutting waste', ['form' => 'bales'], 800, 'kg', 95, ['Fair', 'Good'], true, $city, 80),
            $this->requirement('cotton', 'Need cotton greige fabric around 300 PKR', "{$name} needs unused cotton greige fabric for sampling. Price around 300 PKR per metre is acceptable.", 'Cotton greige fabric', ['weave' => 'plain'], 500, 'm', 300, ['New', 'Good'], false, $needCity, 250),
            $this->requirement('yarn-and-thread', 'Need 200 kg cotton yarn cones', "{$name} needs unused cotton yarn cones for a short production run.", 'Cotton yarn', ['count' => '30s'], 200, 'kg', 500, ['New'], false, $city, 120),
            $this->requirement('paper', 'Need kraft paper rolls', "{$name} needs surplus kraft paper rolls for wrapping and conversion.", 'Kraft paper', ['form' => 'rolls'], 8, 'roll', 4300, ['New', 'Good'], true, $needCity, 400),
            $this->requirement('pet', 'Need 1000 kg PET flakes under 230 PKR', "{$name} needs hot-washed clear PET flakes for extrusion. Maximum 230 PKR per kg.", 'PET flakes', ['washed' => true], 1000, 'kg', 230, ['Good', 'Fair'], false, $needCity, 350),
            $this->requirement('hdpe', 'Need washed HDPE regrind', "{$name} needs washed HDPE drum regrind for crate moulding.", 'HDPE regrind', ['washed' => true], 500, 'kg', 200, ['Good'], true, $city, 150),
            $this->requirement('steel', 'Need stainless steel sheet offcuts', "{$name} needs 304 stainless steel sheet offcuts for small fabricated parts.", 'Stainless steel offcuts', ['grade' => '304'], 200, 'kg', 420, ['Good', 'Fair'], true, $needCity, 300),
            $this->requirement('cardboard', 'Need corrugated carton sheets', "{$name} needs unused corrugated carton sheets for outbound packing.", 'Corrugated cardboard sheets', ['ply' => 5], 400, 'sheet', 55, ['New', 'Good'], false, $city, 100),
            $this->requirement('pallets', 'Need wooden export pallets', "{$name} needs reusable wooden export pallets in standard 1200x1000 mm size.", 'Wooden pallets', ['size_mm' => '1200x1000'], 20, 'piece', 700, ['Good', 'Fair'], true, $needCity, 200),
            $this->requirement('leather-offcuts', 'Need leather offcuts for small goods', "{$name} needs chrome-tanned leather offcuts for wallets and straps.", 'Leather offcuts', ['tannage' => 'chrome'], 40, 'kg', 280, ['Good'], true, $city, 180),
        ];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function listing(
        string $categorySlug,
        string $title,
        string $description,
        string $materialName,
        array $properties,
        float|int $quantity,
        string $unit,
        string $condition,
        float|int $price,
        bool $exchangeAllowed,
        float|int $minimumOrder,
    ): array {
        return [
            'category_slug' => $categorySlug,
            'title' => $title,
            'description' => $description,
            'material_name' => $materialName,
            'material_properties' => $properties,
            'quantity' => $quantity,
            'unit' => $unit,
            'condition' => $condition,
            'price_per_unit' => $price,
            'exchange_allowed' => $exchangeAllowed,
            'minimum_order_quantity' => $minimumOrder,
        ];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  list<string>  $conditions
     * @return array<string, mixed>
     */
    private function requirement(
        string $categorySlug,
        string $title,
        string $description,
        string $materialName,
        array $properties,
        float|int $quantity,
        string $unit,
        float|int $maxPrice,
        array $conditions,
        bool $exchangeAccepted,
        string $city,
        float|int $maxDistanceKm,
    ): array {
        return [
            'category_slug' => $categorySlug,
            'title' => $title,
            'description' => $description,
            'material_name' => $materialName,
            'required_properties' => $properties,
            'quantity' => $quantity,
            'unit' => $unit,
            'max_price_per_unit' => $maxPrice,
            'acceptable_conditions' => $conditions,
            'exchange_accepted' => $exchangeAccepted,
            'city' => $city,
            'maximum_distance_km' => $maxDistanceKm,
        ];
    }

    private function attachImages(
        MaterialListing|MaterialRequirement $record,
        string $folder,
        string $label,
        string $city,
        bool $withGallery,
    ): void {
        if (filled($record->featured_image_path) || ! function_exists('imagecreatetruecolor')) {
            return;
        }

        $featured = $this->storeJpeg($folder.'/'.$record->id.'/featured.jpg', $label, $city, 46, 92, 78);
        $gallery = [];

        if ($withGallery) {
            $gallery[] = $this->storeJpeg($folder.'/'.$record->id.'/gallery-1.jpg', $label.' lot', $city, 72, 84, 110);
            $gallery[] = $this->storeJpeg($folder.'/'.$record->id.'/gallery-2.jpg', $label.' detail', $city, 110, 78, 62);
        }

        $record->forceFill([
            'featured_image_path' => $featured,
            'gallery_images' => $gallery === [] ? null : $gallery,
        ])->saveQuietly();
    }

    private function storeJpeg(string $path, string $label, string $city, int $red, int $green, int $blue): string
    {
        $image = imagecreatetruecolor(960, 640);
        $background = imagecolorallocate($image, $red, $green, $blue);
        $panel = imagecolorallocate($image, 245, 242, 232);
        $ink = imagecolorallocate($image, 28, 36, 32);
        imagefilledrectangle($image, 0, 0, 960, 640, $background);
        imagefilledrectangle($image, 48, 430, 912, 592, $panel);
        imagestring($image, 5, 68, 458, substr($label, 0, 42), $ink);
        imagestring($image, 4, 68, 498, $city.'  |  ReMat evaluation stock', $ink);
        imagestring($image, 3, 68, 538, 'Surplus material photo for search and matching tests', $ink);

        ob_start();
        imagejpeg($image, null, 82);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        Storage::disk('public')->put($path, $binary);

        return $path;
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
