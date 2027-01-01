<?php

namespace App\Console\Commands;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\User;
use App\Support\ListingEmbedder;
use App\Support\ListingSearch;
use App\Support\SearchConstraintExtractor;
use App\Support\SearchConstraintMatcher;
use App\Support\SearchEvaluationDataset;
use App\Support\SearchEvaluationMetrics;
use Database\Seeders\MaterialCategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class EvaluateSearchCommand extends Command
{
    protected $signature = 'search:evaluate {--output= : Directory for JSON, CSV, and Markdown reports}';

    protected $description = 'Evaluate the existing search pipeline against a labelled synthetic query set.';

    public function handle(
        ListingSearch $search,
        ListingEmbedder $embedder,
        SearchConstraintExtractor $extractor,
        SearchConstraintMatcher $matcher,
        SearchEvaluationMetrics $metrics,
    ): int {
        $dataset = SearchEvaluationDataset::make();
        $outputDir = $this->option('output') ?: dirname(base_path()).DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'evaluation';

        $this->callSilent('db:seed', ['--class' => RolePermissionSeeder::class]);
        $this->callSilent('db:seed', ['--class' => MaterialCategorySeeder::class]);

        $marketplaceActiveIds = MaterialListing::query()->where('status', 'active')->pluck('id')->all();
        $marketplaceCount = MaterialListing::query()->count();

        DB::beginTransaction();

        try {
            MaterialListing::withoutEvents(function () use ($marketplaceActiveIds): void {
                if ($marketplaceActiveIds !== []) {
                    MaterialListing::query()->whereIn('id', $marketplaceActiveIds)->update(['status' => 'archived']);
                }
            });

            $idByKey = $this->createEvaluationListings($dataset['listings'], $embedder);
            $keyById = array_flip($idByKey);

            $queryReports = [];
            $latencies = [];
            $strictScores = [];
            $inclusiveScores = [];

            foreach ($dataset['queries'] as $query) {
                $labels = SearchEvaluationDataset::labelsFor($query);
                $started = hrtime(true);
                $pipeline = $this->runSearchPipeline($query['text'], $search, $extractor, $matcher);
                $latencyMs = (hrtime(true) - $started) / 1_000_000;
                $latencies[] = $latencyMs;

                $ranked = [];
                foreach ($pipeline['ranked'] as $index => $row) {
                    $listingId = $row['id'];
                    $key = $keyById[$listingId] ?? null;
                    $label = $key !== null && array_key_exists($key, $labels) ? $labels[$key] : null;

                    $ranked[] = [
                        'rank' => $index + 1,
                        'listing_id' => $listingId,
                        'listing_key' => $key,
                        'section' => $row['section'],
                        'similarity' => $row['similarity'],
                        'title' => $row['title'],
                        'label' => $label,
                    ];
                }

                $rankedKeys = array_map(
                    fn (array $row) => $row['listing_key'] ?? ('missing-'.$row['listing_id']),
                    $ranked,
                );
                $labelMap = $labels;
                foreach ($ranked as $row) {
                    if ($row['listing_key'] === null) {
                        $labelMap['missing-'.$row['listing_id']] = null;
                    }
                }

                $strict = $metrics->precisionAtK($rankedKeys, $labelMap, 5, [2]);
                $inclusive = $metrics->precisionAtK($rankedKeys, $labelMap, 5, [1, 2]);
                $strictScores[] = $strict['precision'];
                $inclusiveScores[] = $inclusive['precision'];

                $reported = array_slice($ranked, 0, 10);

                $queryReports[] = [
                    'id' => $query['id'],
                    'text' => $query['text'],
                    'coverage' => $query['coverage'],
                    'extraction_status' => $pipeline['extraction_status'],
                    'latency_ms' => round($latencyMs, 2),
                    'returned' => count($ranked),
                    'reported' => count($reported),
                    'strict_precision_at_5' => $strict['precision'],
                    'inclusive_precision_at_5' => $inclusive['precision'],
                    'missing_labels_in_top_5' => $strict['missing_labels'],
                    'empty' => $strict['empty'],
                    'results' => $reported,
                ];

                $this->line($query['id'].' '.$query['text'].' returned='.count($ranked).' reported='.count($reported).' latency_ms='.round($latencyMs, 1));
            }

            $summary = [
                'dataset' => [
                    'listings' => count($dataset['listings']),
                    'queries' => count($dataset['queries']),
                    'label_scale' => [
                        '2' => 'Highly relevant',
                        '1' => 'Partially relevant or a useful alternative with discrepancies',
                        '0' => 'Not relevant',
                    ],
                ],
                'metrics' => [
                    'strict_precision_at_5_macro' => $metrics->macroAverage($strictScores),
                    'inclusive_precision_at_5_macro' => $metrics->macroAverage($inclusiveScores),
                    'mean_latency_ms' => $metrics->mean($latencies),
                    'median_latency_ms' => $metrics->median($latencies),
                    'empty_queries' => count(array_filter($queryReports, fn (array $row) => $row['empty'])),
                    'queries_with_missing_labels_in_top_5' => count(array_filter($queryReports, fn (array $row) => $row['missing_labels_in_top_5'] > 0)),
                    'precision_convention' => 'If fewer than 5 results are returned, Precision@5 divides by the actual number returned. Empty result lists are recorded as n/a and excluded from the macro-average. Missing labels are treated as not relevant and counted separately.',
                ],
                'isolation' => [
                    'marketplace_listings_present_before_run' => $marketplaceCount,
                    'marketplace_active_listings_hidden_during_run' => count($marketplaceActiveIds),
                    'records_rolled_back' => true,
                ],
                'queries' => $queryReports,
            ];

            File::ensureDirectoryExists($outputDir);
            File::put($outputDir.DIRECTORY_SEPARATOR.'search-evaluation-results.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
            File::put($outputDir.DIRECTORY_SEPARATOR.'search-evaluation-results.csv', $this->csv($queryReports));
            File::put($outputDir.DIRECTORY_SEPARATOR.'search-evaluation-report.md', $this->markdown($summary));

            $this->newLine();
            $this->info('Search evaluation finished.');
            $this->line('Listings: '.$summary['dataset']['listings']);
            $this->line('Queries: '.$summary['dataset']['queries']);
            $this->line('Strict Precision@5 macro: '.$this->formatMetric($summary['metrics']['strict_precision_at_5_macro']));
            $this->line('Inclusive Precision@5 macro: '.$this->formatMetric($summary['metrics']['inclusive_precision_at_5_macro']));
            $this->line('Mean latency ms: '.$this->formatMetric($summary['metrics']['mean_latency_ms']));
            $this->line('Median latency ms: '.$this->formatMetric($summary['metrics']['median_latency_ms']));
            $this->line('Reports written to '.$outputDir);

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('Search evaluation could not be completed: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            DB::rollBack();
            $this->info('Evaluation records were rolled back. Marketplace listings were restored.');
        }
    }

    /**
     * @param  list<array<string, mixed>>  $listings
     * @return array<string, int>
     */
    private function createEvaluationListings(array $listings, ListingEmbedder $embedder): array
    {
        $categories = MaterialCategory::query()->pluck('id', 'slug');
        $profile = $this->evaluationProfile();
        $idByKey = [];

        foreach ($listings as $listing) {
            $record = MaterialListing::withoutEvents(function () use ($listing, $categories, $profile) {
                return MaterialListing::query()->create([
                    'business_profile_id' => $profile->id,
                    'material_category_id' => $categories[$listing['category_slug']],
                    'title' => $listing['title'],
                    'description' => $listing['description'],
                    'material_name' => $listing['material_name'],
                    'quantity' => $listing['quantity'],
                    'unit' => $listing['unit'],
                    'condition' => $listing['condition'],
                    'price_per_unit' => $listing['price_per_unit'],
                    'currency' => 'PKR',
                    'exchange_allowed' => false,
                    'city' => $listing['city'],
                    'country_code' => 'PK',
                    'available_from' => now()->toDateString(),
                    'available_until' => now()->addMonth()->toDateString(),
                    'status' => 'active',
                ]);
            });

            $embedder->sync($record->fresh('materialCategory'));
            $record->refresh();

            if ($record->embedding === null) {
                throw new \RuntimeException('Embedding failed for evaluation listing '.$listing['key'].'.');
            }

            $idByKey[$listing['key']] = $record->id;

            if (count($idByKey) % 50 === 0) {
                $this->line('Embedded '.count($idByKey).' evaluation listings');
            }
        }

        return $idByKey;
    }

    private function evaluationProfile(): BusinessProfile
    {
        $user = User::query()->create([
            'name' => 'Search Evaluation Seller',
            'email' => 'search.evaluation.'.uniqid().'@evaluation.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('business');

        return BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name' => 'Search Evaluation Seller',
            'business_type' => 'Manufacturer',
            'city' => 'Lahore',
            'country_code' => 'PK',
        ]);
    }

    /**
     * Reuses the same search, extraction, and partition steps as Materials search.
     *
     * @return array{ranked: list<array{id: int, section: string, similarity: float|null, title: string}>, extraction_status: string}
     */
    private function runSearchPipeline(
        string $query,
        ListingSearch $search,
        SearchConstraintExtractor $extractor,
        SearchConstraintMatcher $matcher,
    ): array {
        $listings = $search->search($query, (int) config('matching.search_limit'));
        $extraction = $extractor->extract($query);
        $ranked = [];

        if ($extraction['status'] === 'ok') {
            $partition = $matcher->partition($listings, $extraction['constraints']);
            $otherMinSimilarity = (float) config('matching.search_other_min_similarity');

            foreach ($partition['meeting'] as $listing) {
                $ranked[] = [
                    'id' => $listing->id,
                    'section' => 'exact',
                    'similarity' => $listing->similarity !== null ? (float) $listing->similarity : null,
                    'title' => (string) $listing->title,
                ];
            }

            foreach ($partition['other'] as $listing) {
                if ((float) $listing->similarity > $otherMinSimilarity) {
                    $ranked[] = [
                        'id' => $listing->id,
                        'section' => 'relevant',
                        'similarity' => $listing->similarity !== null ? (float) $listing->similarity : null,
                        'title' => (string) $listing->title,
                    ];
                }
            }
        } else {
            foreach ($listings as $listing) {
                $ranked[] = [
                    'id' => $listing->id,
                    'section' => 'semantic',
                    'similarity' => $listing->similarity !== null ? (float) $listing->similarity : null,
                    'title' => (string) $listing->title,
                ];
            }
        }

        return [
            'ranked' => $ranked,
            'extraction_status' => (string) $extraction['status'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $queryReports
     */
    private function csv(array $queryReports): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['query_id', 'query', 'rank', 'section', 'listing_id', 'listing_key', 'title', 'similarity', 'label', 'strict_precision_at_5', 'inclusive_precision_at_5', 'latency_ms']);

        foreach ($queryReports as $query) {
            if ($query['results'] === []) {
                fputcsv($handle, [$query['id'], $query['text'], '', '', '', '', '', '', '', $query['strict_precision_at_5'], $query['inclusive_precision_at_5'], $query['latency_ms']]);

                continue;
            }

            foreach ($query['results'] as $result) {
                fputcsv($handle, [
                    $query['id'],
                    $query['text'],
                    $result['rank'],
                    $result['section'],
                    $result['listing_id'],
                    $result['listing_key'],
                    $result['title'],
                    $result['similarity'],
                    $result['label'],
                    $query['strict_precision_at_5'],
                    $query['inclusive_precision_at_5'],
                    $query['latency_ms'],
                ]);
            }
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function markdown(array $summary): string
    {
        $lines = [
            '# Search evaluation report',
            '',
            'This report scores the existing search pipeline against a synthetic labelled dataset. Labels were assigned independently of system predictions. These figures are not a production performance claim.',
            '',
            '## Dataset',
            '',
            '- Listings: '.$summary['dataset']['listings'],
            '- Queries: '.$summary['dataset']['queries'],
            '- Labels: `2` highly relevant, `1` partially relevant or a useful alternative, `0` not relevant',
            '',
            '## Metrics',
            '',
            '- Strict Precision@5 macro-average: '.$this->formatMetric($summary['metrics']['strict_precision_at_5_macro']),
            '- Inclusive Precision@5 macro-average: '.$this->formatMetric($summary['metrics']['inclusive_precision_at_5_macro']),
            '- Mean search latency: '.$this->formatMetric($summary['metrics']['mean_latency_ms']).' ms',
            '- Median search latency: '.$this->formatMetric($summary['metrics']['median_latency_ms']).' ms',
            '- Empty queries: '.$summary['metrics']['empty_queries'],
            '- Queries with missing labels in the top 5: '.$summary['metrics']['queries_with_missing_labels_in_top_5'],
            '',
            $summary['metrics']['precision_convention'],
            '',
            'Strict Precision@5 counts only label `2` as relevant. Inclusive Precision@5 counts labels `1` and `2`.',
            '',
            'The ranked list used for Precision@5 is **Matches meeting requirements** first, then **Other relevant materials** above the similarity cutoff. If constraint extraction fails, the semantic fallback list is used. Latency includes MiniLM search and Gemini extraction.',
            '',
            'Reports keep only the top 10 ranked results per query. Precision@5 uses the top 5 of that same ranked list.',
            '',
            '## Ranking errors',
            '',
        ];

        $errors = [];
        foreach ($summary['queries'] as $query) {
            $top = array_slice($query['results'], 0, 5);
            $topHasHigh = false;
            foreach ($top as $result) {
                if ($result['label'] === 2) {
                    $topHasHigh = true;
                    break;
                }
            }

            if ($query['empty']) {
                $errors[] = '- '.$query['id'].' `'.$query['text'].'`: no results returned.';
            } elseif (! $topHasHigh) {
                $errors[] = '- '.$query['id'].' `'.$query['text'].'`: no highly relevant listing in the top 5.';
            } elseif (($top[0]['label'] ?? null) !== 2) {
                $errors[] = '- '.$query['id'].' `'.$query['text'].'`: rank 1 is not highly relevant (label '.($top[0]['label'] ?? 'missing').').';
            }
        }

        $lines[] = $errors === [] ? 'No ranking-error flags were recorded by the report rules above.' : implode(PHP_EOL, $errors);
        $lines[] = '';
        $lines[] = '## Per-query ranking';
        $lines[] = '';

        foreach ($summary['queries'] as $query) {
            $lines[] = '### '.$query['id'].' `'.$query['text'].'`';
            $lines[] = '';
            $lines[] = '- Extraction: '.$query['extraction_status'];
            $lines[] = '- Latency: '.$query['latency_ms'].' ms';
            $lines[] = '- Strict Precision@5: '.$this->formatMetric($query['strict_precision_at_5']);
            $lines[] = '- Inclusive Precision@5: '.$this->formatMetric($query['inclusive_precision_at_5']);
            $lines[] = '';
            $lines[] = '| Rank | Section | Key | Listing ID | Title | Similarity | Label |';
            $lines[] = '| --- | --- | --- | --- | --- | --- | --- |';

            foreach ($query['results'] as $result) {
                $lines[] = '| '.$result['rank'].' | '.$result['section'].' | '.($result['listing_key'] ?? '').' | '.$result['listing_id'].' | '.$result['title'].' | '.$this->formatMetric($result['similarity']).' | '.($result['label'] ?? 'missing').' |';
            }

            $lines[] = '';
        }

        $lines[] = '## Limitations';
        $lines[] = '';
        $lines[] = '- The dataset is synthetic: 500 listings across several material categories, plus 30 queries.';
        $lines[] = '- Labels are assigned from listing fields with reviewable rules, not from search scores or user-study outcomes.';
        $lines[] = '- Search uses MiniLM ranking plus Gemini constraint extraction. Temporary extraction failures fall back to semantic ranking, matching the live search page.';
        $lines[] = '- Marketplace listings are hidden only for the duration of the evaluation transaction and then rolled back.';
        $lines[] = '- Usability testing has not been completed. Use `docs/evaluation/usability-checklist.md`.';
        $lines[] = '';
        $lines[] = '## Rerun';
        $lines[] = '';
        $lines[] = 'From `web/`, with the MiniLM service running and `GEMINI_API_KEY` set:';
        $lines[] = '';
        $lines[] = '```';
        $lines[] = 'php artisan search:evaluate';
        $lines[] = '```';
        $lines[] = '';
        $lines[] = 'Optional: `php artisan search:evaluate --output=../docs/evaluation`';
        $lines[] = '';

        return implode(PHP_EOL, $lines);
    }

    private function formatMetric(mixed $value): string
    {
        if ($value === null) {
            return 'n/a';
        }

        return number_format((float) $value, 3);
    }
}
