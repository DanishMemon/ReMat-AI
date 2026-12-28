<?php

namespace App\Support;

use App\Exceptions\EmbeddingServiceUnavailableException;
use App\Models\MaterialListing;
use Illuminate\Support\Facades\Log;

class ListingEmbedder
{
    public function __construct(
        private readonly EmbeddingClient $embeddings,
    ) {}

    public function sync(MaterialListing $listing, bool $force = false): bool
    {
        $listing->loadMissing('materialCategory');

        $model = (string) config('matching.embedding_model');
        $text = MaterialEmbeddingText::forListing($listing);
        $hash = MaterialEmbeddingText::hash($text, $model);

        if (
            ! $force
            && $listing->embedding !== null
            && $listing->embedding_content_hash === $hash
            && $listing->embedding_model === $model
        ) {
            return false;
        }

        try {
            $vector = $this->embeddings->embed([$text])[0];
        } catch (EmbeddingServiceUnavailableException $exception) {
            Log::warning('Listing embedding was skipped.', [
                'listing_id' => $listing->id,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        $listing->forceFill([
            'embedding' => $vector,
            'embedding_model' => $model,
            'embedding_content_hash' => $hash,
            'embedded_at' => now(),
        ])->saveQuietly();

        return true;
    }

    /**
     * @return array{examined: int, updated: int, skipped: int, failed: int}
     */
    public function backfill(bool $force = false): array
    {
        $metrics = [
            'examined' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        MaterialListing::query()
            ->with('materialCategory')
            ->orderBy('id')
            ->chunkById(32, function ($listings) use ($force, &$metrics): void {
                foreach ($listings as $listing) {
                    $metrics['examined']++;
                    $before = $listing->embedding_content_hash;
                    $updated = $this->sync($listing, $force);
                    $listing->refresh();

                    if ($updated) {
                        $metrics['updated']++;
                        continue;
                    }

                    if ($listing->embedding === null || ($force && $listing->embedding_content_hash === $before)) {
                        $metrics['failed']++;
                        continue;
                    }

                    $metrics['skipped']++;
                }
            });

        return $metrics;
    }
}
