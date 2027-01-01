<?php

namespace Tests\Unit;

use App\Support\SearchEvaluationDataset;
use PHPUnit\Framework\TestCase;

class SearchEvaluationDatasetTest extends TestCase
{
    public function test_dataset_has_required_size_and_complete_labels(): void
    {
        $dataset = SearchEvaluationDataset::make();
        $keys = SearchEvaluationDataset::listingKeys();

        $this->assertCount(500, $dataset['listings']);
        $this->assertCount(30, $dataset['queries']);
        $this->assertCount(count($keys), array_unique($keys));

        foreach ($dataset['queries'] as $query) {
            $labels = SearchEvaluationDataset::labelsFor($query);
            $this->assertCount(count($keys), $labels);

            foreach ($labels as $label) {
                $this->assertContains($label, [0, 1, 2]);
            }

            foreach ([...$query['high'], ...$query['partial']] as $key) {
                $this->assertContains($key, $keys);
            }

            $this->assertNotEmpty($query['high']);
        }

        $coverage = [];
        foreach ($dataset['queries'] as $query) {
            foreach ($query['coverage'] as $tag) {
                $coverage[$tag] = true;
            }
        }

        foreach (['synonym', 'spelling', 'quantity', 'unit', 'price', 'condition', 'city', 'no-location', 'attribute-discrepancy'] as $required) {
            $this->assertArrayHasKey($required, $coverage);
        }
    }
}
