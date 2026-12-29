<?php

namespace App\Support;

use App\Exceptions\EmbeddingServiceUnavailableException;
use App\Models\MaterialListing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListingSearch
{
    public function __construct(
        private readonly EmbeddingClient $embeddings,
        private readonly ListingEmbedder $embedder,
        private readonly MatchScorer $scorer,
    ) {}

    /**
     * @return Collection<int, MaterialListing>
     */
    public function search(string $query, int $limit = 20): Collection
    {
        $query = trim($query);

        if ($query === '') {
            return collect();
        }

        if (! $this->embeddings->health()) {
            throw new EmbeddingServiceUnavailableException(
                'The embedding service is unavailable. Search could not be completed.'
            );
        }

        $this->backfillMissingActiveListings();

        $vector = $this->vectorLiteral($this->embeddings->embed([$query])[0]);
        $limit = max(1, min($limit, 100));

        $rows = DB::select(
            'SELECT id, 1 - (embedding <=> ?::vector) AS similarity
             FROM material_listings
             WHERE status = ?
               AND embedding IS NOT NULL
             ORDER BY embedding <=> ?::vector
             LIMIT ?',
            [$vector, 'active', $vector, $limit],
        );

        $ids = array_map(fn ($row) => (int) $row->id, $rows);
        $listings = MaterialListing::query()
            ->with([
                'materialCategory:id,name,parent_id',
                'businessProfile:id,user_id,business_name,business_type,description,phone,address,city,country_code',
                'businessProfile.user:id,email',
            ])
            ->whereIn('id', $ids)
            ->where('status', 'active')
            ->get()
            ->keyBy('id');

        return collect($rows)
            ->map(function ($row) use ($listings) {
                $listing = $listings->get((int) $row->id);

                if (! $listing) {
                    return null;
                }

                $listing->setAttribute('similarity', $this->scorer->clamp((float) $row->similarity));

                return $listing;
            })
            ->filter()
            ->values();
    }

    private function backfillMissingActiveListings(): void
    {
        MaterialListing::query()
            ->where('status', 'active')
            ->with('materialCategory')
            ->orderBy('id')
            ->each(fn (MaterialListing $listing) => $this->embedder->sync($listing));
    }

    /**
     * @param  list<float>  $embedding
     */
    private function vectorLiteral(array $embedding): string
    {
        return '['.implode(',', array_map(fn ($value) => (string) (float) $value, $embedding)).']';
    }
}
