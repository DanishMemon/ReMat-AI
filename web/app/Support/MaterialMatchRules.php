<?php

namespace App\Support;

use App\Models\MaterialListing;
use App\Models\MaterialRequirement;

class MaterialMatchRules
{
    /**
     * @return array{
     *     compatible: bool,
     *     hard_failures: list<string>,
     *     limitations: list<string>,
     *     facts: array<string, mixed>,
     *     compatibility_score: float,
     *     location_score: float,
     *     price_score: float
     * }
     */
    public function evaluate(MaterialListing $listing, MaterialRequirement $requirement): array
    {
        $hardFailures = [];

        if ((int) $listing->business_profile_id === (int) $requirement->business_profile_id) {
            $hardFailures[] = 'A business cannot match its own listing to its own requirement.';
        }

        if ($listing->status !== 'active') {
            $hardFailures[] = 'The listing is not active.';
        }

        if ($requirement->status !== 'active') {
            $hardFailures[] = 'The requirement is not active.';
        }

        return [
            'compatible' => $hardFailures === [],
            'hard_failures' => $hardFailures,
            'limitations' => [],
            'facts' => [
                'listing_status' => $listing->status,
                'requirement_status' => $requirement->status,
            ],
            'compatibility_score' => $hardFailures === [] ? 1.0 : 0.0,
            'location_score' => (float) config('matching.unknown_component_score'),
            'price_score' => (float) config('matching.unknown_component_score'),
        ];
    }
}
