<?php
// Existing installations can override these defaults in their private runtime.php.
return [
    'OPENAI_MODEL' => 'gpt-6-luna',
    'REASONING_EFFORT' => 'none',
    'MAX_OUTPUT_TOKENS' => 8800,
    'HARD_MAX_OUTPUT_TOKENS' => 16000,
    'CACHE_TTL_HOURS' => 24,
    'GLOBAL_CACHE' => true,
    // Standard USD per million tokens, keyed by exact provider model ID.
    'AI_PRICES' => [
        'gpt-6-luna' => ['input'=>0.10, 'cached'=>0.01, 'write'=>0.125, 'output'=>0.50],
    ],
];
