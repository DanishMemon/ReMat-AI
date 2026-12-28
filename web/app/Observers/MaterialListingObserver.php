<?php

namespace App\Observers;

use App\Models\MaterialListing;
use App\Support\ListingEmbedder;
use App\Support\MaterialEmbeddingText;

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
    }
}
