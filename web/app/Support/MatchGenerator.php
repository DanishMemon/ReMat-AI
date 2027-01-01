<?php

namespace App\Support;

use App\Exceptions\EmbeddingServiceUnavailableException;
use App\Exceptions\MatchingServiceUnavailableException;
use App\Jobs\SendNewMatchEmails;
use App\Models\BusinessProfile;
use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialRequirement;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MatchGenerator
{
    public function __construct(
        private readonly MaterialMatchRules $rules,
        private readonly EmbeddingClient $embeddings,
        private readonly MatchScorer $scorer,
        private readonly SearchConstraintExtractor $extractor,
        private readonly SearchConstraintMatcher $constraintMatcher,
    ) {}

    /**
     * @return array{
     *     candidates_examined: int,
     *     rejected_by_hard_constraints: int,
     *     matches_generated: int,
     *     matches_updated: int,
     *     matches_preserved: int,
     *     matches_expired: int,
     *     semantic_similarities: list<float>,
     *     duration_ms: int
     * }
     */
    public function generateForBusiness(
        BusinessProfile $businessProfile,
        ?int $listingId = null,
        ?int $requirementId = null,
    ): array {
        $lock = Cache::lock('matching:generate:'.$businessProfile->id, 180);

        if (! $lock->get()) {
            throw new MatchingServiceUnavailableException(
                'A match generation run is already in progress for this business.'
            );
        }

        $started = hrtime(true);

        try {
            if (! $this->embeddings->health()) {
                throw new MatchingServiceUnavailableException(
                    'The embedding service is unavailable. Existing matches were left unchanged.'
                );
            }

            $this->ensureCorpusEmbeddings($businessProfile, $listingId, $requirementId);
            $this->ensureCorpusExtractions($businessProfile, $listingId, $requirementId);

            $createdMatchIds = [];

            $metrics = DB::transaction(function () use ($businessProfile, $listingId, $requirementId, $started, &$createdMatchIds) {
                $pairs = $this->candidatePairs($businessProfile, $listingId, $requirementId);

                $metrics = [
                    'candidates_examined' => count($pairs),
                    'rejected_by_hard_constraints' => 0,
                    'matches_generated' => 0,
                    'matches_updated' => 0,
                    'matches_preserved' => 0,
                    'matches_expired' => 0,
                    'semantic_similarities' => [],
                    'duration_ms' => 0,
                ];

                foreach ($pairs as $pair) {
                    [$listing, $requirement, $retrievalSimilarity] = $pair;
                    $listing->refresh();
                    $requirement->refresh();
                    $evaluation = $this->rules->evaluate($listing, $requirement);

                    if (! $evaluation['compatible'] || ! $this->meetsSavedConstraints($listing, $requirement)) {
                        $metrics['rejected_by_hard_constraints']++;

                        continue;
                    }

                    $judgment = [
                        'match' => true,
                        'score' => $retrievalSimilarity,
                        'explanation' => 'This listing was retrieved because its stored embedding is similar to the requirement text.',
                        'reasons' => ['Ranked by MiniLM embedding similarity of the written listing and requirement texts.'],
                        'limitations' => [
                            'Quantity, unit, price, availability, and location are not guaranteed by embedding similarity.',
                        ],
                    ];

                    $metrics['semantic_similarities'][] = $retrievalSimilarity;
                    $finalScore = $this->scorer->clamp($retrievalSimilarity);
                    [$result, $matchId] = $this->persistMatch(
                        $listing,
                        $requirement,
                        $judgment,
                        $retrievalSimilarity,
                        $finalScore,
                    );
                    $metrics[$result]++;

                    if ($result === 'matches_generated' && $matchId) {
                        $createdMatchIds[] = $matchId;
                    }
                }

                $metrics['duration_ms'] = (int) ((hrtime(true) - $started) / 1_000_000);

                return $metrics;
            });

            foreach (array_unique($createdMatchIds) as $matchId) {
                SendNewMatchEmails::dispatch($matchId);
            }

            return $metrics;
        } catch (EmbeddingServiceUnavailableException $exception) {
            throw new MatchingServiceUnavailableException(
                'The embedding service is unavailable. Existing matches were left unchanged.',
                0,
                $exception,
            );
        } finally {
            $lock->release();
        }
    }

    /**
     * @return list<array{0: MaterialListing, 1: MaterialRequirement, 2: float}>
     */
    public function candidatePairs(
        BusinessProfile $businessProfile,
        ?int $listingId = null,
        ?int $requirementId = null,
    ): array {
        $pairs = [];
        $minSimilarity = $this->minimumSimilarity();

        $ownedRequirements = MaterialRequirement::query()
            ->where('business_profile_id', $businessProfile->id)
            ->where('status', 'active')
            ->when($requirementId, fn ($query) => $query->whereKey($requirementId))
            ->with(['materialCategory', 'businessProfile'])
            ->get();

        foreach ($ownedRequirements as $requirement) {
            foreach ($this->retrieveListings($requirement, $businessProfile, $listingId, $minSimilarity) as [$listing, $similarity]) {
                $pairs[$listing->id.':'.$requirement->id] = [$listing, $requirement, $similarity];
            }
        }

        $ownedListings = MaterialListing::query()
            ->where('business_profile_id', $businessProfile->id)
            ->where('status', 'active')
            ->when($listingId, fn ($query) => $query->whereKey($listingId))
            ->with(['materialCategory', 'businessProfile'])
            ->get();

        foreach ($ownedListings as $listing) {
            foreach ($this->retrieveRequirements($listing, $businessProfile, $requirementId, $minSimilarity) as [$requirement, $similarity]) {
                $pairs[$listing->id.':'.$requirement->id] = [$listing, $requirement, $similarity];
            }
        }

        return array_values($pairs);
    }

    private function ensureCorpusEmbeddings(
        BusinessProfile $businessProfile,
        ?int $listingId,
        ?int $requirementId,
    ): void {
        $listings = MaterialListing::query()
            ->where('status', 'active')
            ->when($listingId, fn ($query) => $query->where(function ($inner) use ($businessProfile, $listingId) {
                $inner->whereKey($listingId)
                    ->orWhere('business_profile_id', '!=', $businessProfile->id);
            }))
            ->with('materialCategory')
            ->get();

        $requirements = MaterialRequirement::query()
            ->where('status', 'active')
            ->when($requirementId, fn ($query) => $query->where(function ($inner) use ($businessProfile, $requirementId) {
                $inner->whereKey($requirementId)
                    ->orWhere('business_profile_id', '!=', $businessProfile->id);
            }))
            ->with('materialCategory')
            ->get();

        $this->ensureRecordEmbeddings($listings, $requirements);
    }

    private function ensureCorpusExtractions(
        BusinessProfile $businessProfile,
        ?int $listingId,
        ?int $requirementId,
    ): void {
        $listings = MaterialListing::query()
            ->where('status', 'active')
            ->when($listingId, fn ($query) => $query->where(function ($inner) use ($businessProfile, $listingId) {
                $inner->whereKey($listingId)
                    ->orWhere('business_profile_id', '!=', $businessProfile->id);
            }))
            ->with('materialCategory')
            ->get();

        $requirements = MaterialRequirement::query()
            ->where('status', 'active')
            ->when($requirementId, fn ($query) => $query->where(function ($inner) use ($businessProfile, $requirementId) {
                $inner->whereKey($requirementId)
                    ->orWhere('business_profile_id', '!=', $businessProfile->id);
            }))
            ->with('materialCategory')
            ->get();

        foreach ($listings as $listing) {
            $this->extractor->syncListing($listing);
        }

        foreach ($requirements as $requirement) {
            $this->extractor->syncRequirement($requirement);
        }
    }

    private function meetsSavedConstraints(MaterialListing $listing, MaterialRequirement $requirement): bool
    {
        if ($requirement->extraction_status !== 'ok' || ! is_array($requirement->extracted_constraints)) {
            return true;
        }

        $partition = $this->constraintMatcher->partition(
            collect([$listing]),
            $requirement->extracted_constraints,
        );

        return $partition['meeting']->isNotEmpty();
    }

    /**
     * @return list<array{0: MaterialListing, 1: float}>
     */
    private function retrieveListings(
        MaterialRequirement $requirement,
        BusinessProfile $businessProfile,
        ?int $listingId,
        float $minSimilarity,
    ): array {
        $requirement->refresh();
        $vector = $this->vectorLiteral($requirement->embedding);

        if ($vector === null) {
            return [];
        }

        $bindings = [$vector, $businessProfile->id];
        $sql = 'SELECT id, 1 - (embedding <=> ?::vector) AS similarity
                FROM material_listings
                WHERE status = \'active\'
                  AND business_profile_id != ?
                  AND embedding IS NOT NULL';

        if ($listingId) {
            $sql .= ' AND id = ?';
            $bindings[] = $listingId;
        }

        $sql .= ' AND 1 - (embedding <=> ?::vector) >= ?
                  ORDER BY embedding <=> ?::vector';
        $bindings[] = $vector;
        $bindings[] = $minSimilarity;
        $bindings[] = $vector;

        $rows = DB::select($sql, $bindings);
        $ids = array_map(fn ($row) => (int) $row->id, $rows);
        $listings = MaterialListing::query()
            ->with(['materialCategory', 'businessProfile'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $retrieved = [];

        foreach ($rows as $row) {
            $listing = $listings->get((int) $row->id);

            if ($listing) {
                $retrieved[] = [$listing, $this->scorer->clamp((float) $row->similarity)];
            }
        }

        return $retrieved;
    }

    /**
     * @return list<array{0: MaterialRequirement, 1: float}>
     */
    private function retrieveRequirements(
        MaterialListing $listing,
        BusinessProfile $businessProfile,
        ?int $requirementId,
        float $minSimilarity,
    ): array {
        $listing->refresh();
        $vector = $this->vectorLiteral($listing->embedding);

        if ($vector === null) {
            return [];
        }

        $bindings = [$vector, $businessProfile->id];
        $sql = 'SELECT id, 1 - (embedding <=> ?::vector) AS similarity
                FROM material_requirements
                WHERE status = \'active\'
                  AND business_profile_id != ?
                  AND embedding IS NOT NULL';

        if ($requirementId) {
            $sql .= ' AND id = ?';
            $bindings[] = $requirementId;
        }

        $sql .= ' AND 1 - (embedding <=> ?::vector) >= ?
                  ORDER BY embedding <=> ?::vector';
        $bindings[] = $vector;
        $bindings[] = $minSimilarity;
        $bindings[] = $vector;

        $rows = DB::select($sql, $bindings);
        $ids = array_map(fn ($row) => (int) $row->id, $rows);
        $requirements = MaterialRequirement::query()
            ->with(['materialCategory', 'businessProfile'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $retrieved = [];

        foreach ($rows as $row) {
            $requirement = $requirements->get((int) $row->id);

            if ($requirement) {
                $retrieved[] = [$requirement, $this->scorer->clamp((float) $row->similarity)];
            }
        }

        return $retrieved;
    }

    /**
     * @param  Collection<int, MaterialListing>  $listings
     * @param  Collection<int, MaterialRequirement>  $requirements
     */
    private function ensureRecordEmbeddings($listings, $requirements): void
    {
        $model = (string) config('matching.embedding_model');
        $pending = [];

        foreach ($listings as $listing) {
            $text = MaterialEmbeddingText::forListing($listing);
            $hash = MaterialEmbeddingText::hash($text, $model);

            if ($listing->embedding === null || $listing->embedding_content_hash !== $hash || $listing->embedding_model !== $model) {
                $pending['listing:'.$listing->id] = [$listing, $text, $hash];
            }
        }

        foreach ($requirements as $requirement) {
            $text = MaterialEmbeddingText::forRequirement($requirement);
            $hash = MaterialEmbeddingText::hash($text, $model);

            if ($requirement->embedding === null || $requirement->embedding_content_hash !== $hash || $requirement->embedding_model !== $model) {
                $pending['requirement:'.$requirement->id] = [$requirement, $text, $hash];
            }
        }

        if ($pending === []) {
            return;
        }

        foreach (array_chunk(array_values($pending), 32) as $chunk) {
            $vectors = $this->embeddings->embed(array_map(fn ($item) => $item[1], $chunk));

            foreach ($chunk as $index => [$record, $text, $hash]) {
                $record->forceFill([
                    'embedding' => $vectors[$index],
                    'embedding_model' => $model,
                    'embedding_content_hash' => $hash,
                    'embedded_at' => now(),
                ])->saveQuietly();
            }
        }
    }

    private function minimumSimilarity(): float
    {
        return $this->scorer->clamp((float) config('matching.min_similarity'));
    }

    private function vectorLiteral(mixed $embedding): ?string
    {
        if (! is_array($embedding) || $embedding === []) {
            return null;
        }

        return '['.implode(',', array_map(fn ($value) => (string) (float) $value, $embedding)).']';
    }

    /**
     * @param  array{match: bool, score: float, explanation: string, reasons: list<string>, limitations: list<string>}  $judgment
     */
    private function persistMatch(
        MaterialListing $listing,
        MaterialRequirement $requirement,
        array $judgment,
        float $retrievalSimilarity,
        float $finalScore,
    ): array {
        $existing = MaterialMatch::query()
            ->where('material_listing_id', $listing->id)
            ->where('material_requirement_id', $requirement->id)
            ->lockForUpdate()
            ->first();

        $payload = [
            'semantic_similarity' => round($retrievalSimilarity, 5),
            'compatibility_score' => round($judgment['score'], 5),
            'location_score' => null,
            'price_score' => null,
            'final_score' => round($finalScore, 5),
            'explanation' => $this->explanation($listing, $requirement, $judgment, $retrievalSimilarity, $finalScore),
            'generated_at' => now(),
        ];

        if ($existing) {
            if (in_array($existing->status, ['accepted', 'rejected'], true)) {
                return ['matches_preserved', $existing->id];
            }

            $existing->fill($payload + ['status' => 'suggested'])->save();

            return ['matches_updated', $existing->id];
        }

        try {
            $match = MaterialMatch::query()->create($payload + [
                'material_listing_id' => $listing->id,
                'material_requirement_id' => $requirement->id,
                'status' => 'suggested',
            ]);
        } catch (UniqueConstraintViolationException) {
            $existing = MaterialMatch::query()
                ->where('material_listing_id', $listing->id)
                ->where('material_requirement_id', $requirement->id)
                ->first();

            return ['matches_preserved', $existing?->id];
        }

        return ['matches_generated', $match->id];
    }

    /**
     * @param  array{match: bool, score: float, explanation: string, reasons: list<string>, limitations: list<string>}  $judgment
     * @return array<string, mixed>
     */
    private function explanation(
        MaterialListing $listing,
        MaterialRequirement $requirement,
        array $judgment,
        float $retrievalSimilarity,
        float $finalScore,
    ): array {
        return [
            'summary' => $judgment['explanation'],
            'method' => 'semantic-retrieval',
            'retrieved_facts' => [
                'listing' => MaterialEmbeddingText::forListing($listing),
                'requirement' => MaterialEmbeddingText::forRequirement($requirement),
            ],
            'reasons' => $judgment['reasons'],
            'limitations' => $judgment['limitations'],
            'semantic_similarity' => [
                'value' => round($retrievalSimilarity, 5),
                'method' => 'pgvector cosine similarity of sentence embeddings',
                'model' => config('matching.embedding_model'),
                'note' => 'Retrieval similarity is an embedding estimate. Quantity, unit, price, availability, and location are not guaranteed by this score.',
            ],
            'scores' => [
                'retrieval_similarity' => round($retrievalSimilarity, 5),
                'generator_score' => round($judgment['score'], 5),
                'final_score' => round($finalScore, 5),
            ],
            'embedding' => [
                'model' => config('matching.embedding_model'),
                'note' => 'The listing and requirement were compared with stored MiniLM embeddings. This is not a verified transaction.',
            ],
            'listing' => [
                'title' => $listing->title,
                'material_name' => $listing->material_name,
            ],
            'requirement' => [
                'title' => $requirement->title,
                'material_name' => $requirement->material_name,
            ],
        ];
    }
}
