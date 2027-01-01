<?php

namespace Tests\Unit;

use App\Support\SearchEvaluationMetrics;
use PHPUnit\Framework\TestCase;

class SearchEvaluationMetricsTest extends TestCase
{
    public function test_strict_and_inclusive_precision_at_5(): void
    {
        $metrics = new SearchEvaluationMetrics;
        $ranked = ['A', 'B', 'C', 'D', 'E'];
        $labels = ['A' => 2, 'B' => 1, 'C' => 0, 'D' => 2, 'E' => 1];

        $strict = $metrics->precisionAtK($ranked, $labels, 5, [2]);
        $inclusive = $metrics->precisionAtK($ranked, $labels, 5, [1, 2]);

        $this->assertSame(0.4, $strict['precision']);
        $this->assertSame(0.8, $inclusive['precision']);
        $this->assertSame(0, $strict['missing_labels']);
    }

    public function test_precision_divides_by_actual_count_when_fewer_than_five_results(): void
    {
        $metrics = new SearchEvaluationMetrics;
        $result = $metrics->precisionAtK(['A', 'B', 'C'], ['A' => 2, 'B' => 0, 'C' => 2], 5, [2]);

        $this->assertSame(3, $result['considered']);
        $this->assertEqualsWithDelta(2 / 3, $result['precision'], 0.0001);
        $this->assertFalse($result['empty']);
    }

    public function test_empty_results_return_null_precision(): void
    {
        $metrics = new SearchEvaluationMetrics;
        $result = $metrics->precisionAtK([], ['A' => 2], 5, [2]);

        $this->assertNull($result['precision']);
        $this->assertTrue($result['empty']);
        $this->assertSame(0, $result['considered']);
    }

    public function test_missing_labels_are_not_counted_as_relevant(): void
    {
        $metrics = new SearchEvaluationMetrics;
        $result = $metrics->precisionAtK(['A', 'B', 'C'], ['A' => 2], 5, [2]);

        $this->assertSame(2, $result['missing_labels']);
        $this->assertEqualsWithDelta(1 / 3, $result['precision'], 0.0001);
    }

    public function test_macro_average_skips_null_query_scores(): void
    {
        $metrics = new SearchEvaluationMetrics;

        $this->assertSame(0.5, $metrics->macroAverage([1.0, null, 0.0]));
        $this->assertNull($metrics->macroAverage([null, null]));
    }

    public function test_mean_and_median_latency(): void
    {
        $metrics = new SearchEvaluationMetrics;

        $this->assertSame(20.0, $metrics->mean([10.0, 20.0, 30.0]));
        $this->assertSame(20.0, $metrics->median([30.0, 10.0, 20.0]));
        $this->assertSame(15.0, $metrics->median([10.0, 20.0]));
        $this->assertNull($metrics->mean([]));
        $this->assertNull($metrics->median([]));
    }
}
