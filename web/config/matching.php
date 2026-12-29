<?php

return [
    'ai_url' => env('MATCHING_AI_URL', 'http://127.0.0.1:8001'),
    'timeout_seconds' => (int) env('MATCHING_AI_TIMEOUT', 120),
    'embedding_model' => env('MATCHING_EMBEDDING_MODEL', 'sentence-transformers/all-MiniLM-L6-v2'),
    'embedding_dimensions' => (int) env('MATCHING_EMBEDDING_DIMENSIONS', 384),
    'min_similarity' => (float) env('MATCHING_MIN_SIMILARITY', 0.45),
    'search_limit' => (int) env('MATCHING_SEARCH_LIMIT', 100),
    'search_other_min_similarity' => (float) env('MATCHING_SEARCH_OTHER_MIN_SIMILARITY', 0.25),
    'unknown_component_score' => 0.50,
    'gemini_api_key' => env('GEMINI_API_KEY'),
    'gemini_url' => env('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'gemini_timeout' => (int) env('GEMINI_TIMEOUT', 20),
];
