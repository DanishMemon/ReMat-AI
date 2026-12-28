<?php

return [
    'ai_url' => env('MATCHING_AI_URL', 'http://127.0.0.1:8001'),
    'timeout_seconds' => (int) env('MATCHING_AI_TIMEOUT', 120),
    'embedding_model' => env('MATCHING_EMBEDDING_MODEL', 'sentence-transformers/all-MiniLM-L6-v2'),
    'embedding_dimensions' => (int) env('MATCHING_EMBEDDING_DIMENSIONS', 384),
    'min_similarity' => (float) env('MATCHING_MIN_SIMILARITY', 0.45),
    'search_limit' => (int) env('MATCHING_SEARCH_LIMIT', 20),
    'unknown_component_score' => 0.50,
    'openrouter_api_key' => env('OPENROUTER_API_KEY'),
    'openrouter_url' => env('OPENROUTER_API_URL', 'https://openrouter.ai/api/v1/chat/completions'),
    'openrouter_model' => env('OPENROUTER_MODEL', 'particle-ai/particle-1:free'),
    'openrouter_timeout' => (int) env('OPENROUTER_TIMEOUT', 20),
];
