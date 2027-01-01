<?php

namespace App\Observers;

use App\Jobs\MatchMaterialRecord;
use App\Models\MaterialListing;
use App\Support\ListingEmbedder;
use App\Support\MaterialEmbeddingText;
use Illuminate\Support\Facades\Log;

class MaterialListingObserver
{
    public function __construct(
        private readonly ListingEmbedder $embedder,
    ) {}

    public function saved(MaterialListing $listing): void
    {
        if (
            $listing->wasRecentlyCreated
            || $listing->wasChanged(MaterialEmbeddingText::LISTING_SEARCH_FIELDS)
            || $listing->embedding === null
        ) {
            $this->embedder->sync($listing);
        }

        if ($listing->status !== 'active') {
            return;
        }

        try {
            MatchMaterialRecord::dispatch('listing', $listing->id);
        } catch (\Throwable $exception) {
            Log::warning('Automatic listing matching could not be queued.', [
                'listing_id' => $listing->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
