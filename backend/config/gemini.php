<?php

return [

    'api_key' => env('GEMINI_API_KEY'),

    'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),

    // Primary models (override in .env). Fallbacks run if primary returns 404/503/quota.
    'summary_model' => env('GEMINI_SUMMARY_MODEL', 'gemini-flash-latest'),

    'summary_model_fallbacks' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('GEMINI_SUMMARY_MODEL_FALLBACKS', 'gemini-2.5-flash-lite,gemini-2.0-flash'))
    ))),

    'embedding_model' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),

    'embedding_model_fallbacks' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('GEMINI_EMBEDDING_MODEL_FALLBACKS', ''))
    ))),

    'timeout' => (int) env('GEMINI_TIMEOUT', 30),

    'summary_max_length' => (int) env('GEMINI_SUMMARY_MAX_LENGTH', 500),

    'semantic_search' => [
        'max_results' => (int) env('GEMINI_SEARCH_MAX_RESULTS', 10),
        'min_similarity' => (float) env('GEMINI_MIN_SIMILARITY', 0.3),
    ],

];
