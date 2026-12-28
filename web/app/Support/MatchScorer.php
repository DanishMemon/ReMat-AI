<?php

namespace App\Support;

class MatchScorer
{
    /**
     * @param  array{semantic_similarity: float, compatibility_score: float, location_score: float, price_score: float}  $components
     */
    public function finalScore(array $components): float
    {
        $weights = config('matching.weights');

        $score = ((float) $weights['semantic_similarity'] * $components['semantic_similarity'])
            + ((float) $weights['compatibility_score'] * $components['compatibility_score'])
            + ((float) $weights['location_score'] * $components['location_score'])
            + ((float) $weights['price_score'] * $components['price_score']);

        return $this->clamp($score);
    }

    /**
     * @param  list<float>  $left
     * @param  list<float>  $right
     */
    public function cosineSimilarity(array $left, array $right): float
    {
        $dot = 0.0;
        $leftNorm = 0.0;
        $rightNorm = 0.0;
        $length = min(count($left), count($right));

        for ($i = 0; $i < $length; $i++) {
            $dot += $left[$i] * $right[$i];
            $leftNorm += $left[$i] ** 2;
            $rightNorm += $right[$i] ** 2;
        }

        if ($leftNorm <= 0.0 || $rightNorm <= 0.0) {
            return 0.0;
        }

        $cosine = $dot / (sqrt($leftNorm) * sqrt($rightNorm));

        return $this->clamp($cosine);
    }

    public function clamp(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
