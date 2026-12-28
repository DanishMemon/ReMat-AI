<?php

namespace App\Console\Commands;

use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
use App\Models\User;
use App\Support\MatchGenerator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EvaluateMatchingCommand extends Command
{
    protected $signature = 'matching:evaluate {--keep : Keep the isolated evaluation records instead of rolling them back}';

    protected $description = 'Run a reproducible matching evaluation on isolated records and print ranking metrics.';

    public function handle(MatchGenerator $generator): int
    {
        $this->info('Scoring formula:');
        $this->line('final_score = retrieval_similarity');
        $this->line('Candidates are retrieved with MiniLM embeddings stored in pgvector.');
        $this->newLine();

        $this->callSilent('db:seed', ['--class' => RolePermissionSeeder::class]);

        DB::beginTransaction();

        try {
            $dataset = $this->createEvaluationDataset();
            $metrics = $generator->generateForBusiness($dataset['buyer']);

            $ranked = $dataset['requirement']->materialMatches()
                ->orderByDesc('final_score')
                ->pluck('material_listing_id')
                ->all();

            $relevant = [$dataset['relevant_listing']->id];
            $precisionAt1 = $this->precisionAtK($ranked, $relevant, 1);
            $precisionAt3 = $this->precisionAtK($ranked, $relevant, 3);

            $this->table(
                ['Metric', 'Value'],
                [
                    ['Candidates examined', $metrics['candidates_examined']],
                    ['Rejected by hard gates', $metrics['rejected_by_hard_constraints']],
                    ['Matches generated', $metrics['matches_generated']],
                    ['Generation time (ms)', $metrics['duration_ms']],
                    ['Retrieval similarities', $metrics['semantic_similarities'] === [] ? 'none' : implode(', ', array_map(fn ($value) => number_format($value, 3), $metrics['semantic_similarities']))],
                    ['Precision@1', $precisionAt1 === null ? 'n/a' : number_format($precisionAt1, 3)],
                    ['Precision@3', $precisionAt3 === null ? 'n/a' : number_format($precisionAt3, 3)],
                    ['Duplicate pairs', $this->duplicatePairCount()],
                ],
            );

            $this->newLine();
            $this->comment('This evaluation uses isolated records created by the command. It is not a production performance claim.');

            if ($this->option('keep')) {
                DB::commit();
                $this->warn('Evaluation records were kept because --keep was provided.');
            } else {
                DB::rollBack();
                $this->info('Evaluation records were rolled back.');
            }

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            DB::rollBack();
            $this->error('Evaluation could not be completed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * @return array{buyer: BusinessProfile, requirement: MaterialRequirement, relevant_listing: MaterialListing}
     */
    private function createEvaluationDataset(): array
    {
        $category = MaterialCategory::query()->create([
            'name' => 'Evaluation Textiles '.uniqid(),
            'slug' => 'evaluation-textiles-'.uniqid(),
        ]);

        $seller = $this->business('Evaluation Seller '.uniqid(), 'Lahore');
        $otherSeller = $this->business('Evaluation Other Seller '.uniqid(), 'Karachi');
        $buyer = $this->business('Evaluation Buyer '.uniqid(), 'Lahore');

        $relevant = MaterialListing::query()->create([
            'business_profile_id' => $seller->id,
            'material_category_id' => $category->id,
            'title' => 'Surplus cotton fabric rolls',
            'description' => 'Clean surplus cotton fabric suitable for garment production.',
            'material_name' => 'Cotton fabric',
            'material_properties' => ['grade' => 'A'],
            'quantity' => 120,
            'unit' => 'kg',
            'condition' => 'Good',
            'price_per_unit' => 250,
            'currency' => 'PKR',
            'exchange_allowed' => false,
            'city' => 'Lahore',
            'country_code' => 'PK',
            'latitude' => 31.5203700,
            'longitude' => 74.3587490,
            'available_from' => now()->toDateString(),
            'available_until' => now()->addMonth()->toDateString(),
            'status' => 'active',
        ]);

        MaterialListing::query()->create([
            'business_profile_id' => $otherSeller->id,
            'material_category_id' => $category->id,
            'title' => 'Scrap steel beams',
            'description' => 'Heavy steel beams leftover from construction.',
            'material_name' => 'Steel beams',
            'material_properties' => ['grade' => 'B'],
            'quantity' => 20,
            'unit' => 'ton',
            'condition' => 'Fair',
            'price_per_unit' => 180000,
            'currency' => 'PKR',
            'exchange_allowed' => false,
            'city' => 'Karachi',
            'country_code' => 'PK',
            'status' => 'active',
        ]);

        $requirement = MaterialRequirement::query()->create([
            'business_profile_id' => $buyer->id,
            'material_category_id' => $category->id,
            'title' => 'Need cotton fabric for production',
            'description' => 'Looking for surplus cotton fabric for garment production.',
            'material_name' => 'Cotton fabric',
            'required_properties' => ['grade' => 'A'],
            'quantity' => 80,
            'unit' => 'kg',
            'max_price_per_unit' => 300,
            'currency' => 'PKR',
            'acceptable_conditions' => ['Good', 'Fair'],
            'exchange_accepted' => false,
            'city' => 'Lahore',
            'country_code' => 'PK',
            'maximum_distance_km' => 80,
            'needed_by' => now()->addWeeks(2)->toDateString(),
            'status' => 'active',
        ]);

        return [
            'buyer' => $buyer,
            'requirement' => $requirement,
            'relevant_listing' => $relevant,
        ];
    }

    private function business(string $name, string $city): BusinessProfile
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@evaluation.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('business');

        return BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name' => $name,
            'business_type' => 'Manufacturer',
            'city' => $city,
            'country_code' => 'PK',
            'latitude' => $city === 'Lahore' ? 31.5203700 : 24.8607000,
            'longitude' => $city === 'Lahore' ? 74.3587490 : 67.0011000,
        ]);
    }

    /**
     * @param  list<int>  $ranked
     * @param  list<int>  $relevant
     */
    private function precisionAtK(array $ranked, array $relevant, int $k): ?float
    {
        if ($ranked === []) {
            return null;
        }

        $top = array_slice($ranked, 0, $k);
        $hits = count(array_intersect($top, $relevant));

        return $hits / min($k, count($top));
    }

    private function duplicatePairCount(): int
    {
        return (int) DB::table('material_matches')
            ->select('material_listing_id', 'material_requirement_id', DB::raw('COUNT(*) as pair_count'))
            ->groupBy('material_listing_id', 'material_requirement_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();
    }
}
