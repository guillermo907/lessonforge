<?php
// Copy to runtime.php. Never share this file after filling it in.
return [
    'CONTACT_EMAIL' => 'support@lessonforge.jazzcoda.com', // Public support mailbox; create it in cPanel before use
    'APP_NAME' => 'Planea tu Clase', // Label in the header and page titles
    'BASE_URL' => '', // Full HTTPS address, including any subfolder, no trailing slash
    'DB_HOST' => 'localhost', // MySQL server name from cPanel
    'DB_NAME' => '', // Full database name including account prefix
    'DB_USER' => '', // Full database username including account prefix
    'DB_PASSWORD' => '', // Database user's password
    'OPENAI_API_KEY' => '', // Server-side API project key, never a browser session token
    // Optional model IDs for compatible images/generations (base64) and audio/speech (MP3).
    'STUDIO_IMAGE_MODEL' => '',
    'STUDIO_SPEECH_MODEL' => '',
    'STUDIO_YOUTUBE_KEY' => '', // Optional YouTube Data API key for video search
    'OPENAI_MODEL' => 'gpt-6-luna', // Chat Completions model with strict Structured Outputs
    'REASONING_EFFORT' => 'none', // none, low or medium. Admin settings override this default.
    'MAX_OUTPUT_TOKENS' => 8800, // Global completion budget per call, including reasoning
    'HARD_MAX_OUTPUT_TOKENS' => 16000, // Server ceiling for all actions, at least 128
    'CACHE_TTL_HOURS' => 24, // 1 to 720 hours
    'GLOBAL_CACHE' => true, // Shared cache for source-free create requests
    'AI_PRICES' => [ // Estimated USD per million tokens by model. Add rows for other models.
        'gpt-6-luna' => ['input'=>0.10, 'cached'=>0.01, 'write'=>0.125, 'output'=>0.50],
    ],
    'AI_STREAMING' => true, // Set false for JSON-only providers
    'OPENAI_BASE_URL' => 'https://api.openai.com/v1', // Trusted API origin and version
    // Uses the existing Google web client and callback, with separate consent per action.
    'GOOGLE_DRIVE_ENABLED' => true, // Enable Google Drive API in Cloud Console
    'GOOGLE_YOUTUBE_ENABLED' => true, // Enable YouTube Data API v3 for editable captions
    'SUPADATA_API_KEY' => '', // Optional public video captions. Import transcripts.sql first.
    'SUPADATA_ALLOW_TRANSCRIPTION' => false, // Offer paid speech recognition when captions are absent
    'TRANSCRIPTS_DAILY_SITE' => 30, // Supadata requests per UTC day, zero disables
    'TRANSCRIPTS_DAILY_USER' => 5, // Per signed-in teacher per UTC day
    'GOOGLE_CLIENT_ID' => '', // Google web client ID, optional
    'GOOGLE_CLIENT_SECRET' => '', // Matching client secret, optional
    // Use a separate test database. Webhook /billing/webhook receives checkout.session.completed, checkout.session.expired and invoice.paid.
    'STRIPE' => ['enabled'=>false,'sandbox'=>true,'key'=>'','secret'=>''],
    'CHECKOUT_PRO' => '', // Optional HTTPS checkout link. Empty disables checkout
    'CHECKOUT_MAX' => '', // Optional HTTPS checkout link. Does not activate plans automatically
];
