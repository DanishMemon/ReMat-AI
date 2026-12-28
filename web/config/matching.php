<?php

return [
    'ai_url' => env('MATCHING_AI_URL', 'http://127.0.0.1:8001'),
    'timeout_seconds' => (int) env('MATCHING_AI_TIMEOUT', 120),
    'embedding_model' => env('MATCHING_EMBEDDING_MODEL', 'sentence-transformers/all-MiniLM-L6-v2'),
    'embedding_dimensions' => (int) env('MATCHING_EMBEDDING_DIMENSIONS', 384),
    'min_similarity' => (float) env('MATCHING_MIN_SIMILARITY', 0.45),
    'search_limit' => (int) env('MATCHING_SEARCH_LIMIT', 20),
    'unknown_component_score' => 0.50,
];
