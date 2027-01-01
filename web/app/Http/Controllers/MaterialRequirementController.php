<?php

namespace App\Http\Controllers;

use App\Http\Requests\MaterialRequirementRequest;
use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialRequirement;
use App\Support\MaterialImageStore;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaterialRequirementController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MaterialRequirement::class);

        $businessProfile = $this->businessProfile($request);
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $categoryId = $request->query('category');

        $allowedStatuses = ['active', 'fulfilled', 'cancelled', 'archived'];

        $requirementsQuery = MaterialRequirement::query()
            ->where('business_profile_id', $businessProfile->id)
            ->with('materialCategory:id,name,parent_id')
            ->withCount([
                'materialMatches as matches_count' => fn ($query) => $query->presentable(),
            ]);

        if ($search !== '') {
            $term = '%'.$search.'%';

            $requirementsQuery->where(function ($query) use ($term): void {
                $query->whereLike('title', $term)
                    ->orWhereLike('material_name', $term)
                    ->orWhereLike('description', $term);
            });
        }

        if (in_array($status, $allowedStatuses, true)) {
            $requirementsQuery->where('status', $status);
        }

        if (filled($categoryId) && ctype_digit((string) $categoryId)) {
            $category = MaterialCategory::query()->find((int) $categoryId);

            if ($category) {
                $categoryIds = $category->children()->pluck('id')->push($category->id);
                $requirementsQuery->whereIn('material_category_id', $categoryIds);
            }
        }

        $requirements = $requirementsQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $ownedRequirements = MaterialRequirement::query()
            ->where('business_profile_id', $businessProfile->id);

        return Inertia::render('Requirements/Index', [
            'requirements' => $requirements,
            'categories' => $this->categories(),
            'filters' => [
                'search' => $search,
                'status' => in_array($status, $allowedStatuses, true) ? $status : '',
                'category' => filled($categoryId) && ctype_digit((string) $categoryId)
                    ? (string) $categoryId
                    : '',
            ],
            'counts' => [
                'total' => (clone $ownedRequirements)->count(),
                'active' => (clone $ownedRequirements)->where('status', 'active')->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', MaterialRequirement::class);

        $businessProfile = $this->businessProfile($request);

        return Inertia::render('Requirements/Create', [
            'categories' => $this->categories(),
            'defaults' => $this->formDefaults($businessProfile),
        ]);
    }

    public function store(MaterialRequirementRequest $request, MaterialImageStore $images): RedirectResponse
    {
        $this->authorize('create', MaterialRequirement::class);

        $businessProfile = $this->businessProfile($request);
        $validated = $this->requirementAttributes($request);
        $validated['business_profile_id'] = $businessProfile->id;
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['country_code'] = $validated['country_code'] ?? 'PK';
        $validated['currency'] = $validated['currency'] ?? 'PKR';

        $requirement = MaterialRequirement::query()->create($validated);
        $images->sync($requirement, $request, 'requirements');

        return redirect()
            ->route('requirements.show', $requirement)
            ->with('success', 'Material requirement created successfully.');
    }

    public function show(Request $request, MaterialRequirement $materialRequirement): Response
    {
        $this->authorizeOwnedRequirement($request, $materialRequirement, 'view');

        $materialRequirement->load('materialCategory:id,name,parent_id');
        $materialRequirement->loadCount([
            'materialMatches as matches_count' => fn ($query) => $query->presentable(),
        ]);

        return Inertia::render('Requirements/Show', [
            'requirement' => $materialRequirement,
        ]);
    }

    public function edit(Request $request, MaterialRequirement $materialRequirement): Response
    {
        $this->authorizeOwnedRequirement($request, $materialRequirement, 'update');

        $materialRequirement->load('materialCategory:id,name,parent_id');

        return Inertia::render('Requirements/Edit', [
            'requirement' => $materialRequirement,
            'categories' => $this->categories(),
        ]);
    }

    public function update(MaterialRequirementRequest $request, MaterialRequirement $materialRequirement, MaterialImageStore $images): RedirectResponse
    {
        $this->authorizeOwnedRequirement($request, $materialRequirement, 'update');

        $validated = $this->requirementAttributes($request);
        unset($validated['business_profile_id']);

        $materialRequirement->update($validated);
        $images->sync($materialRequirement, $request, 'requirements');

        return redirect()
            ->route('requirements.show', $materialRequirement)
            ->with('success', 'Material requirement updated successfully.');
    }

    public function cancel(Request $request, MaterialRequirement $materialRequirement): RedirectResponse
    {
        $this->authorizeOwnedRequirement($request, $materialRequirement, 'cancel');

        if ($materialRequirement->status === 'cancelled') {
            return redirect()
                ->route('requirements.show', $materialRequirement)
                ->with('success', 'This requirement is already cancelled.');
        }

        if ($materialRequirement->status !== 'active') {
            return redirect()
                ->route('requirements.show', $materialRequirement)
                ->with('error', 'Only active requirements can be cancelled.');
        }

        $materialRequirement->update(['status' => 'cancelled']);

        return redirect()
            ->route('requirements.index')
            ->with('success', 'Material requirement cancelled successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function requirementAttributes(MaterialRequirementRequest $request): array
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

    private function authorizeOwnedRequirement(Request $request, MaterialRequirement $materialRequirement, string $ability): void
    {
        $profile = $this->businessProfile($request);

        abort_unless(
            (int) $materialRequirement->business_profile_id === (int) $profile->id,
            404
        );

        $this->authorize($ability, $materialRequirement);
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
    private function formDefaults(BusinessProfile $businessProfile): array
    {
        return [
            'city' => $businessProfile->city,
            'country_code' => $businessProfile->country_code ?: 'PK',
            'currency' => 'PKR',
            'status' => 'active',
            'exchange_accepted' => false,
        ];
    }
}
