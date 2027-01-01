<?php

namespace App\Http\Controllers;

use App\Exceptions\EmbeddingServiceUnavailableException;
use App\Http\Requests\MaterialListingRequest;
use App\Http\Requests\MaterialListingSearchRequest;
use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Support\ListingSearch;
use App\Support\MaterialImageStore;
use App\Support\SearchConstraintExtractor;
use App\Support\SearchConstraintMatcher;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaterialListingController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MaterialListing::class);

        $businessProfile = $this->businessProfile($request);
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $categoryId = $request->query('category');

        $allowedStatuses = ['active', 'reserved', 'completed', 'archived'];

        $listingsQuery = MaterialListing::query()
            ->where('business_profile_id', $businessProfile->id)
            ->with('materialCategory:id,name,parent_id')
            ->withCount([
                'materialMatches as matches_count' => fn ($query) => $query->presentable(),
            ]);

        if ($search !== '') {
            $term = '%'.$search.'%';

            $listingsQuery->where(function ($query) use ($term): void {
                $query->whereLike('title', $term)
                    ->orWhereLike('material_name', $term)
                    ->orWhereLike('description', $term);
            });
        }

        if (in_array($status, $allowedStatuses, true)) {
            $listingsQuery->where('status', $status);
        }

        if (filled($categoryId) && ctype_digit((string) $categoryId)) {
            $category = MaterialCategory::query()->find((int) $categoryId);

            if ($category) {
                $categoryIds = $category->children()->pluck('id')->push($category->id);
                $listingsQuery->whereIn('material_category_id', $categoryIds);
            }
        }

        $listings = $listingsQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $ownedListings = MaterialListing::query()
            ->where('business_profile_id', $businessProfile->id);

        return Inertia::render('Materials/Index', [
            'listings' => $listings,
            'categories' => $this->categories(),
            'filters' => [
                'search' => $search,
                'status' => in_array($status, $allowedStatuses, true) ? $status : '',
                'category' => filled($categoryId) && ctype_digit((string) $categoryId)
                    ? (string) $categoryId
                    : '',
            ],
            'counts' => [
                'total' => (clone $ownedListings)->count(),
                'active' => (clone $ownedListings)->where('status', 'active')->count(),
            ],
        ]);
    }

    public function search(
        MaterialListingSearchRequest $request,
        ListingSearch $search,
        SearchConstraintExtractor $extractor,
        SearchConstraintMatcher $matcher,
    ): Response {
        $this->authorize('viewAny', MaterialListing::class);

        $businessProfile = $this->businessProfile($request);
        $query = trim((string) $request->validated('q', ''));
        $results = [];
        $meetingRequirements = [];
        $otherRelevant = [];
        $error = null;
        $extraction = [
            'status' => 'skipped',
            'constraints' => [],
            'message' => null,
        ];

        if ($query !== '') {
            try {
                $listings = $search->search($query, (int) config('matching.search_limit'));
                $results = $listings->map(fn (MaterialListing $listing) => $this->presentSearchListing($listing, $businessProfile->id))->all();
                $extraction = $extractor->extract($query);

                if ($extraction['status'] === 'ok') {
                    $partition = $matcher->partition($listings, $extraction['constraints']);
                    $meetingRequirements = $partition['meeting']
                        ->map(fn (MaterialListing $listing) => $this->presentSearchListing($listing, $businessProfile->id))
                        ->all();
                    $otherMinSimilarity = (float) config('matching.search_other_min_similarity');
                    $otherRelevant = $partition['other']
                        ->filter(fn (MaterialListing $listing) => (float) $listing->similarity > $otherMinSimilarity)
                        ->map(fn (MaterialListing $listing) => $this->presentSearchListing($listing, $businessProfile->id))
                        ->values()
                        ->all();
                }
            } catch (EmbeddingServiceUnavailableException $exception) {
                $error = $exception->getMessage();
            }
        }

        return Inertia::render('Materials/Search', [
            'query' => $query,
            'results' => $results,
            'meetingRequirements' => $meetingRequirements,
            'otherRelevant' => $otherRelevant,
            'extraction' => $extraction,
            'error' => $error,
            'disclaimer' => '',
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', MaterialListing::class);

        $businessProfile = $this->businessProfile($request);

        return Inertia::render('Materials/Create', [
            'categories' => $this->categories(),
            'defaults' => $this->formDefaults($businessProfile),
        ]);
    }

    public function store(MaterialListingRequest $request, MaterialImageStore $images): RedirectResponse
    {
        $this->authorize('create', MaterialListing::class);

        $businessProfile = $this->businessProfile($request);
        $validated = $this->listingAttributes($request);
        $validated['business_profile_id'] = $businessProfile->id;
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['country_code'] = $validated['country_code'] ?? 'PK';
        $validated['currency'] = $validated['currency'] ?? 'PKR';

        $listing = MaterialListing::query()->create($validated);
        $images->sync($listing, $request, 'listings');

        return redirect()
            ->route('materials.show', $listing)
            ->with('success', 'Material listing created successfully.');
    }

    public function show(Request $request, MaterialListing $materialListing): Response
    {
        $this->authorizeOwnedListing($request, $materialListing, 'view');

        $materialListing->load('materialCategory:id,name,parent_id');
        $materialListing->loadCount([
            'materialMatches as matches_count' => fn ($query) => $query->presentable(),
        ]);

        return Inertia::render('Materials/Show', [
            'listing' => $materialListing,
        ]);
    }

    public function edit(Request $request, MaterialListing $materialListing): Response
    {
        $this->authorizeOwnedListing($request, $materialListing, 'update');

        $materialListing->load('materialCategory:id,name,parent_id');

        return Inertia::render('Materials/Edit', [
            'listing' => $materialListing,
            'categories' => $this->categories(),
        ]);
    }

    public function update(MaterialListingRequest $request, MaterialListing $materialListing, MaterialImageStore $images): RedirectResponse
    {
        $this->authorizeOwnedListing($request, $materialListing, 'update');

        $validated = $this->listingAttributes($request);
        unset($validated['business_profile_id']);

        $materialListing->update($validated);
        $images->sync($materialListing, $request, 'listings');

        return redirect()
            ->route('materials.show', $materialListing)
            ->with('success', 'Material listing updated successfully.');
    }

    public function archive(Request $request, MaterialListing $materialListing): RedirectResponse
    {
        $this->authorizeOwnedListing($request, $materialListing, 'archive');

        if ($materialListing->status === 'archived') {
            return redirect()
                ->route('materials.show', $materialListing)
                ->with('success', 'This listing is already archived.');
        }

        $materialListing->update(['status' => 'archived']);

        return redirect()
            ->route('materials.index')
            ->with('success', 'Material listing archived successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function listingAttributes(MaterialListingRequest $request): array
    {
        $validated = $request->validated();

        unset(
            $validated['featured_image'],
            $validated['gallery_images'],
            $validated['remove_featured_image'],
            $validated['remove_gallery_images'],
        );

        return $validated;
    }

    private function businessProfile(Request $request): BusinessProfile
    {
        $profile = $request->user()?->businessProfile;

        abort_unless($profile, 403);

        return $profile;
    }

    private function authorizeOwnedListing(Request $request, MaterialListing $materialListing, string $ability): void
    {
        $profile = $this->businessProfile($request);

        abort_unless(
            (int) $materialListing->business_profile_id === (int) $profile->id,
            404
        );

        $this->authorize($ability, $materialListing);
    }

    /**
     * @return Collection<int, MaterialCategory>
     */
    private function categories()
    {
        return MaterialCategory::query()
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSearchListing(MaterialListing $listing, int $businessProfileId): array
    {
        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'material_name' => $listing->material_name,
            'description' => $listing->description,
            'quantity' => $listing->quantity,
            'unit' => $listing->unit,
            'condition' => $listing->condition,
            'price_per_unit' => $listing->price_per_unit,
            'currency' => $listing->currency,
            'city' => $listing->city,
            'country_code' => $listing->country_code,
            'available_from' => $listing->available_from?->toDateString(),
            'available_until' => $listing->available_until?->toDateString(),
            'status' => $listing->status,
            'featured_image_url' => $listing->featured_image_url,
            'similarity' => $listing->similarity,
            'is_own' => (int) $listing->business_profile_id === $businessProfileId,
            'material_category' => $listing->materialCategory,
            'business_profile' => $listing->businessProfile ? [
                'id' => $listing->businessProfile->id,
                'business_name' => $listing->businessProfile->business_name,
                'city' => $listing->businessProfile->city,
                'phone' => $listing->businessProfile->phone,
                'email' => $listing->businessProfile->user?->email,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formDefaults(BusinessProfile $businessProfile): array
    {
        return [
            'city' => $businessProfile->city,
            'country_code' => $businessProfile->country_code ?: 'PK',
            'address' => $businessProfile->address,
            'latitude' => $businessProfile->latitude,
            'longitude' => $businessProfile->longitude,
            'currency' => 'PKR',
            'status' => 'active',
            'exchange_allowed' => false,
        ];
    }
}
