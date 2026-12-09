<?php

return [
    /*
     * Support desk business hours. Egyptian SMEs work Sunday to Thursday; the
     * weekend is Friday and Saturday. Times are local to the configured timezone.
     */
    'business_hours' => [
        'timezone' => env('SANAD_BUSINESS_TIMEZONE', 'Africa/Cairo'),
        'days' => [0, 1, 2, 3, 4], // Sunday .. Thursday
        'start' => '09:00',
        'end' => '17:00',
    ],

    'webhook' => [
        'secret' => env('SANAD_WEBHOOK_SECRET', ''),
        'tolerance_seconds' => 300,
    ],

    'embeddings' => [
        'provider' => env('SANAD_EMBEDDING_PROVIDER', 'deterministic'),
        'dimensions' => (int) env('SANAD_EMBEDDING_DIMENSIONS', 384),
        'model' => env('SANAD_EMBEDDING_MODEL', 'text-embedding-3-small'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('OPENAI_API_KEY', ''),
        'batch_size' => 32,
    ],

    'retrieval' => [
        'k' => (int) env('SANAD_RETRIEVAL_K', 5),
        'min_score' => (float) env('SANAD_RETRIEVAL_MIN_SCORE', 0.12),
        'rrf_k' => 60,
        // Lexical evidence is weighted above vector evidence because the default
        // provider is a hashing embedder; lower this when a real embedding model
        // is configured.
        'lexical_weight' => (float) env('SANAD_LEXICAL_WEIGHT', 0.65),
        'candidate_pool' => 40,
    ],

    'drafts' => [
        'provider' => env('SANAD_DRAFT_PROVIDER', 'grounded'),
        'model' => env('SANAD_DRAFT_MODEL', 'gpt-4o-mini'),
        'max_citations' => 3,
    ],

    'demo' => [
        'email' => env('SANAD_DEMO_EMAIL', 'sara@sanad.test'),
        'password' => env('SANAD_DEMO_PASSWORD', 'sanad1234'),
    ],
];
