<?php

namespace App\Http\Controllers;

use App\Exceptions\MatchingServiceUnavailableException;
use App\Http\Requests\GenerateMatchesRequest;
use App\Http\Requests\MaterialMatchFeedbackRequest;
use App\Models\BusinessProfile;
use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialMatchFeedback;
use App\Models\MaterialRequirement;
use App\Support\MatchGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaterialMatchController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MaterialMatch::class);

        $businessProfile = $this->businessProfile($request);
        $status = (string) $request->query('status', '');
        $allowedStatuses = ['suggested', 'accepted', 'rejected', 'expired'];

        $statusFilter = in_array($status, $allowedStatuses, true) ? $status : '';
        $listingId = $this->ownedRecordId($request->query('listing_id'));
        $requirementId = $this->ownedRecordId($request->query('requirement_id'));
        $listingTitle = null;
        $requirementTitle = null;

        if ($listingId && $requirementId) {
            abort(404);
        }

        if ($listingId) {
            $listing = MaterialListing::query()->findOrFail($listingId);
            abort_unless((int) $listing->business_profile_id === (int) $businessProfile->id, 404);
            $listingTitle = $listing->title;
        }

        if ($requirementId) {
            $requirement = MaterialRequirement::query()->findOrFail($requirementId);
            abort_unless((int) $requirement->business_profile_id === (int) $businessProfile->id, 404);
            $requirementTitle = $requirement->title;
        }

        $requirementQuery = $this->ownedRequirementMatchesQuery($businessProfile);
        $listingQuery = $this->ownedListingMatchesQuery($businessProfile);

        if ($listingId) {
            $requirementQuery->whereRaw('1 = 0');
            $listingQuery->where('material_listing_id', $listingId);
        }

        if ($requirementId) {
            $listingQuery->whereRaw('1 = 0');
            $requirementQuery->where('material_requirement_id', $requirementId);
        }

        $requirementMatches = $this->paginatedMatches(
            $requirementQuery,
            $statusFilter,
            'requirement_page',
        );
        $listingMatches = $this->paginatedMatches(
            $listingQuery,
            $statusFilter,
            'listing_page',
        );

        $ownedMatches = $this->ownedMatchesQuery($businessProfile)->presentable();

        if ($listingId) {
            $ownedMatches->where('material_listing_id', $listingId);
        }

        if ($requirementId) {
            $ownedMatches->where('material_requirement_id', $requirementId);
        }

        $hasGenerated = $this->ownedMatchesQuery($businessProfile)->exists();
        $activeListingCount = MaterialListing::query()
            ->where('business_profile_id', $businessProfile->id)
            ->where('status', 'active')
            ->count();
        $activeRequirementCount = MaterialRequirement::query()
            ->where('business_profile_id', $businessProfile->id)
            ->where('status', 'active')
            ->count();

        return Inertia::render('Matches/Index', [
            'requirementMatches' => $requirementMatches,
            'listingMatches' => $listingMatches,
            'filters' => [
                'status' => $statusFilter,
                'listing_id' => $listingId,
                'requirement_id' => $requirementId,
                'listing_title' => $listingTitle,
                'requirement_title' => $requirementTitle,
            ],
            'counts' => [
                'total' => (clone $ownedMatches)->count(),
                'suggested' => (clone $ownedMatches)->where('status', 'suggested')->count(),
            ],
            'generation' => [
                'has_generated' => $hasGenerated,
                'active_listings' => $activeListingCount,
                'active_requirements' => $activeRequirementCount,
            ],
        ]);
    }

    public function generate(GenerateMatchesRequest $request, MatchGenerator $generator): RedirectResponse
    {
        $this->authorize('generate', MaterialMatch::class);

        $businessProfile = $this->businessProfile($request);
        $listingId = $request->validated('listing_id');
        $requirementId = $request->validated('requirement_id');

        if ($listingId) {
            $listing = MaterialListing::query()->findOrFail($listingId);
            abort_unless((int) $listing->business_profile_id === (int) $businessProfile->id, 404);
        }

        if ($requirementId) {
            $requirement = MaterialRequirement::query()->findOrFail($requirementId);
            abort_unless((int) $requirement->business_profile_id === (int) $businessProfile->id, 404);
        }

        try {
            $metrics = $generator->generateForBusiness(
                $businessProfile,
                $listingId ? (int) $listingId : null,
                $requirementId ? (int) $requirementId : null,
            );
        } catch (MatchingServiceUnavailableException $exception) {
            return redirect()
                ->route('matches.index')
                ->with('error', $exception->getMessage());
        }

        $message = $metrics['matches_generated'] + $metrics['matches_updated'] > 0
            ? 'Matches refreshed. '.$metrics['matches_generated'].' new and '.$metrics['matches_updated'].' updated.'
            : 'Match generation finished. No similar active pairs were found for the current records.';

        return redirect()
            ->route('matches.index')
            ->with('success', $message)
            ->with('matching_metrics', $metrics);
    }

    public function show(Request $request, MaterialMatch $materialMatch): Response
    {
        $this->authorizeMatch($request, $materialMatch, 'view');

        $materialMatch->load([
            'materialListing.businessProfile:id,user_id,business_name,city,country_code,phone',
            'materialListing.businessProfile.user:id,email',
            'materialListing.materialCategory:id,name,parent_id',
            'materialRequirement.businessProfile:id,user_id,business_name,city,country_code,phone',
            'materialRequirement.businessProfile.user:id,email',
            'materialRequirement.materialCategory:id,name,parent_id',
            'feedback' => fn ($query) => $query->where('user_id', $request->user()->id),
        ]);

        return Inertia::render('Matches/Show', [
            'match' => $this->presentMatch($materialMatch, $request),
        ]);
    }

    public function accept(Request $request, MaterialMatch $materialMatch): RedirectResponse
    {
        return $this->decide($request, $materialMatch, 'accepted', 'Match accepted.');
    }

    public function reject(Request $request, MaterialMatch $materialMatch): RedirectResponse
    {
        return $this->decide($request, $materialMatch, 'rejected', 'Match rejected.');
    }

    public function feedback(MaterialMatchFeedbackRequest $request, MaterialMatch $materialMatch): RedirectResponse
    {
        $this->authorizeMatch($request, $materialMatch, 'feedback');

        MaterialMatchFeedback::query()->updateOrCreate(
            [
                'material_match_id' => $materialMatch->id,
                'user_id' => $request->user()->id,
            ],
            [
                'feedback' => $request->validated('feedback'),
                'comment' => $request->validated('comment'),
                'created_at' => now(),
            ],
        );

        return redirect()
            ->route('matches.show', $materialMatch)
            ->with('success', 'Feedback saved. This does not change the match decision or train the model.');
    }

    private function decide(
        Request $request,
        MaterialMatch $materialMatch,
        string $status,
        string $message,
    ): RedirectResponse {
        $this->authorizeMatch($request, $materialMatch, 'decide');

        if ($materialMatch->status === 'expired') {
            return redirect()
                ->route('matches.show', $materialMatch)
                ->with('error', 'Expired matches cannot be accepted or rejected.');
        }

        if ($materialMatch->status === 'suggested' && ! $materialMatch->isActionable()) {
            return redirect()
                ->route('matches.show', $materialMatch)
                ->with('error', 'This suggestion is no longer actionable.');
        }

        if ($materialMatch->status === $status) {
            return redirect()
                ->route('matches.show', $materialMatch)
                ->with('success', 'This match is already '.$status.'.');
        }

        $materialMatch->update(['status' => $status]);

        return redirect()
            ->route('matches.show', $materialMatch)
            ->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentMatch(MaterialMatch $materialMatch, Request $request): array
    {
        $profileId = (int) $this->businessProfile($request)->id;
        $listing = $materialMatch->materialListing;
        $requirement = $materialMatch->materialRequirement;
        $ownsListing = (int) $listing->business_profile_id === $profileId;
        $counterpart = $ownsListing ? $requirement->businessProfile : $listing->businessProfile;

        return [
            'id' => $materialMatch->id,
            'status' => $materialMatch->status,
            'actionable' => $materialMatch->isActionable(),
            'semantic_similarity' => $materialMatch->semantic_similarity,
            'compatibility_score' => $materialMatch->compatibility_score,
            'location_score' => $materialMatch->location_score,
            'price_score' => $materialMatch->price_score,
            'final_score' => $materialMatch->final_score,
            'generated_at' => optional($materialMatch->generated_at)?->toIso8601String(),
            'explanation' => $materialMatch->explanation,
            'role' => $ownsListing ? 'listing_owner' : 'requirement_owner',
            'counterpart' => [
                'business_profile_id' => $counterpart?->id,
                'business_name' => $counterpart?->business_name,
                'phone' => $counterpart?->phone,
                'email' => $counterpart?->user?->email,
            ],
            'listing' => [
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
                'exchange_allowed' => $listing->exchange_allowed,
                'status' => $listing->status,
                'category' => $listing->materialCategory?->name,
                'business_name' => $listing->businessProfile?->business_name,
                'featured_image_url' => $listing->featured_image_url,
                'gallery_image_urls' => $listing->gallery_image_urls,
            ],
            'requirement' => [
                'id' => $requirement->id,
                'title' => $requirement->title,
                'material_name' => $requirement->material_name,
                'description' => $requirement->description,
                'quantity' => $requirement->quantity,
                'unit' => $requirement->unit,
                'max_price_per_unit' => $requirement->max_price_per_unit,
                'currency' => $requirement->currency,
                'city' => $requirement->city,
                'country_code' => $requirement->country_code,
                'exchange_accepted' => $requirement->exchange_accepted,
                'status' => $requirement->status,
                'category' => $requirement->materialCategory?->name,
                'business_name' => $requirement->businessProfile?->business_name,
                'featured_image_url' => $requirement->featured_image_url,
                'gallery_image_urls' => $requirement->gallery_image_urls,
            ],
            'feedback' => $materialMatch->feedback->first()?->only(['feedback', 'comment']),
        ];
    }

    private function ownedMatchesQuery(BusinessProfile $businessProfile)
    {
        return MaterialMatch::query()->where(function ($query) use ($businessProfile) {
            $query->whereHas(
                'materialListing',
                fn ($listing) => $listing->where('business_profile_id', $businessProfile->id)
            )->orWhereHas(
                'materialRequirement',
                fn ($requirement) => $requirement->where('business_profile_id', $businessProfile->id)
            );
        });
    }

    private function ownedRequirementMatchesQuery(BusinessProfile $businessProfile)
    {
        return MaterialMatch::query()->whereHas(
            'materialRequirement',
            fn ($requirement) => $requirement->where('business_profile_id', $businessProfile->id)
        );
    }

    private function ownedListingMatchesQuery(BusinessProfile $businessProfile)
    {
        return MaterialMatch::query()->whereHas(
            'materialListing',
            fn ($listing) => $listing->where('business_profile_id', $businessProfile->id)
        );
    }

    private function paginatedMatches($query, string $status, string $pageName)
    {
        $matchesQuery = $query
            ->presentable()
            ->with([
                'materialListing:id,business_profile_id,material_category_id,title,material_name,quantity,unit,condition,price_per_unit,currency,city,country_code,status',
                'materialListing.businessProfile:id,business_name,city,country_code',
                'materialListing.materialCategory:id,name,parent_id',
                'materialRequirement:id,business_profile_id,material_category_id,title,material_name,quantity,unit,max_price_per_unit,currency,city,country_code,status',
                'materialRequirement.businessProfile:id,business_name,city,country_code',
                'materialRequirement.materialCategory:id,name,parent_id',
            ]);

        if ($status !== '') {
            $matchesQuery->where('status', $status);
        }

        return $matchesQuery
            ->orderByDesc('final_score')
            ->orderByDesc('generated_at')
            ->paginate(10, ['*'], $pageName)
            ->withQueryString();
    }

    private function authorizeMatch(Request $request, MaterialMatch $materialMatch, string $ability): void
    {
        $profile = $this->businessProfile($request);
        $materialMatch->loadMissing(['materialListing', 'materialRequirement']);

        $isParticipant = (int) $materialMatch->materialListing?->business_profile_id === (int) $profile->id
            || (int) $materialMatch->materialRequirement?->business_profile_id === (int) $profile->id;

        abort_unless($isParticipant, 404);

        $this->authorize($ability, $materialMatch);
    }

    private function ownedRecordId(mixed $value): ?int
    {
        if (! filled($value) || ! ctype_digit((string) $value)) {
            return null;
        }

        return (int) $value;
    }

    private function businessProfile(Request $request): BusinessProfile
    {
        $profile = $request->user()?->businessProfile;

        abort_unless($profile, 403);

        return $profile;
    }
}
