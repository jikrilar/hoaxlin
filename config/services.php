<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Internal BERT Inference Service
    |--------------------------------------------------------------------------
    |
    | The FastAPI service hosting the fine-tuned IndoBERT classifier. The HTTP
    | timeout must stay below the job timeout, which must stay below the queue
    | retry_after, otherwise a job can be reclaimed while it is still running.
    |
    */

    'bert' => [
        'policy_fingerprint' => env('BERT_POLICY_FINGERPRINT'),
        'allow_legacy_response' => (bool) env('BERT_ALLOW_LEGACY_RESPONSE', false),
        'url' => env('BERT_SERVICE_URL', 'http://127.0.0.1:8001'),
        'internal_token' => env('BERT_SERVICE_TOKEN'),
        'callback_url' => env('BERT_CALLBACK_URL'),
        'connect_timeout' => (int) env('BERT_SERVICE_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('BERT_SERVICE_TIMEOUT', 30),
        'metadata_timeout' => (int) env('BERT_METADATA_TIMEOUT', 3),
        'train_timeout' => (int) env('BERT_TRAIN_TIMEOUT', 15),
        'activate_timeout' => (int) env('BERT_ACTIVATE_TIMEOUT', 60),
        'max_train_csv_bytes' => (int) env('BERT_MAX_TRAIN_CSV_BYTES', 26214400),
        'max_text_length' => (int) env('BERT_MAX_TEXT_LENGTH', 20000),
        'tries' => (int) env('BERT_SERVICE_TRIES', 5),
        'backoff' => [5, 15, 45, 120, 300],
        'breaker' => [
            'failures' => (int) env('BERT_BREAKER_FAILURES', 5),
            'window' => (int) env('BERT_BREAKER_WINDOW', 60),
            'cooldown' => (int) env('BERT_BREAKER_COOLDOWN', 30),
        ],
        'cache_ttl' => (int) env('BERT_CACHE_TTL', 604800),
        'confidence_threshold' => (float) env('BERT_CONFIDENCE_THRESHOLD', 0.65),
        'model_version' => env('BERT_MODEL_VERSION', 'unknown'),
        // Owner-supplied release date (YYYY-MM-DD) for the frozen baseline
        // version. Empty means unknown: never guess a date.
        'baseline_released_at' => env('BERT_BASELINE_RELEASED_AT') ?: null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Internal RAG Retrieval Service
    |--------------------------------------------------------------------------
    |
    | Local evidence retrieval is independently deployable from the classifier.
    | A null minimum score leaves filtering to the service default (no filter).
    |
    */

    'rag' => [
        'url' => env('RAG_SERVICE_URL', 'http://127.0.0.1:8002'),
        'internal_token' => env('RAG_SERVICE_TOKEN'),
        'connect_timeout' => (int) env('RAG_SERVICE_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('RAG_SERVICE_TIMEOUT', 15),
        'top_k' => (int) env('RAG_TOP_K', 3),
        // Owner-approved threshold (E-6, 2026-12-06): min_score 0.60 chosen from the
        // evaluation-v2 sweep. Keeps 93.2% of out-of-KB queries empty at the cost
        // of ~10% positive recall. env() override is kept for experiments only.
        'min_score' => env('RAG_MIN_SCORE', 0.60),
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenAI Support Services
    |--------------------------------------------------------------------------
    |
    | Used only for OCR, transcription, article cleanup and narrative phrasing.
    | Classification always remains with BERT. The monthly quota caps spend on
    | a publicly reachable endpoint.
    |
    */

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'organization' => env('OPENAI_ORGANIZATION'),
        'chat_model' => env('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
        'translation_model' => env('OPENAI_TRANSLATION_MODEL', env('OPENAI_CHAT_MODEL', 'gpt-4o-mini')),
        'translation_prompt_version' => env('OPENAI_TRANSLATION_PROMPT_VERSION', '1.0'),
        'translation_max_output_tokens' => (int) env('OPENAI_TRANSLATION_MAX_OUTPUT_TOKENS', 4096),
        'vision_model' => env('OPENAI_VISION_MODEL', 'gpt-4o-mini'),
        'transcribe_model' => env('OPENAI_TRANSCRIBE_MODEL', 'whisper-1'),
        'connect_timeout' => (int) env('OPENAI_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('OPENAI_TIMEOUT', 45),
        'tries' => (int) env('OPENAI_TRIES', 3),
        'backoff' => [10, 60, 180],
        'breaker' => [
            'failures' => (int) env('OPENAI_BREAKER_FAILURES', 5),
            'window' => (int) env('OPENAI_BREAKER_WINDOW', 60),
            'cooldown' => (int) env('OPENAI_BREAKER_COOLDOWN', 60),
        ],
        'cache_ttl' => (int) env('OPENAI_CACHE_TTL', 2592000),
        'rate_limit_per_minute' => (int) env('OPENAI_RATE_LIMIT_PER_MINUTE', 60),
        'monthly_quota_usd' => (float) env('OPENAI_MONTHLY_QUOTA_USD', 25.0),
        // Upper-bound reservations prevent concurrent calls from collectively
        // exceeding the durable monthly budget before actual usage is known.
        'reservation_usd' => [
            'ocr' => (float) env('OPENAI_OCR_RESERVATION_USD', 1.0),
            'translation' => (float) env('OPENAI_TRANSLATION_RESERVATION_USD', 0.25),
            'transcription' => (float) env('OPENAI_TRANSCRIPTION_RESERVATION_USD', 0.05),
            'explanation' => (float) env('OPENAI_EXPLANATION_RESERVATION_USD', 0.25),
        ],
        'prompt_version' => env('OPENAI_PROMPT_VERSION', '1.0'),
    ],

    'external_http' => [
        'max_redirects' => (int) env('EXTERNAL_HTTP_MAX_REDIRECTS', 3),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
