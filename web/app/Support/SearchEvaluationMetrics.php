<?php

namespace App\Support;

class SearchEvaluationMetrics
{
    /**
     * Precision@k using the actual returned count when fewer than k results exist.
     * Empty result lists return null. Missing labels are treated as not relevant.
     *
     * @param  list<string>  $rankedKeys
     * @param  array<string, int|null>  $labels
     * @param  list<int>  $relevantLabels
     * @return array{
     *     precision: float|null,
     *     considered: int,
     *     hits: int,
     *     missing_labels: int,
     *     empty: bool
     * }
     */
    public function precisionAtK(array $rankedKeys, array $labels, int $k, array $relevantLabels): array
    {
        if ($rankedKeys === []) {
            return [
                'precision' => null,
                'considered' => 0,
                'hits' => 0,
                'missing_labels' => 0,
                'empty' => true,
            ];
        }

        $top = array_slice($rankedKeys, 0, $k);
        $hits = 0;
        $missing = 0;

        foreach ($top as $key) {
            if (! array_key_exists($key, $labels) || $labels[$key] === null) {
                $missing++;

                continue;
            }

            if (in_array((int) $labels[$key], $relevantLabels, true)) {
                $hits++;
            }
        }

        $considered = count($top);

        return [
            'precision' => $hits / $considered,
            'considered' => $considered,
            'hits' => $hits,
            'missing_labels' => $missing,
            'empty' => false,
        ];
    }

    /**
     * @param  list<float|null>  $values
     */
    public function macroAverage(array $values): ?float
    {
        $present = array_values(array_filter($values, fn ($value) => $value !== null));

        if ($present === []) {
            return null;
        }

        return array_sum($present) / count($present);
    }

    /**
     * @param  list<float>  $values
     */
    public function mean(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        return array_sum($values) / count($values);
    }

    /**
     * @param  list<float>  $values
     */
    public function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        if ($count % 2 === 1) {
            return $values[$middle];
        }

        return ($values[$middle - 1] + $values[$middle]) / 2;
    }
}
