<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Zoho CRM Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Zoho CRM API integration using the official PHP SDK 8.0
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Environment
    |--------------------------------------------------------------------------
    |
    | Specify the Zoho environment. Options: 'production', 'sandbox', 'developer'
    |
    */
    'environment' => env('ZOHO_CRM_ENVIRONMENT', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Domain
    |--------------------------------------------------------------------------
    |
    | Specify the Zoho domain. Options: 'com', 'eu', 'in', 'com.cn', 'com.au', 'jp', 'ca'
    |
    */
    'domain' => env('ZOHO_CRM_DOMAIN', 'com'),

    /*
    |--------------------------------------------------------------------------
    | OAuth Configuration
    |--------------------------------------------------------------------------
    |
    | OAuth credentials for Zoho CRM API authentication
    |
    */
    'oauth' => [
        'client_id' => env('ZOHO_CRM_CLIENT_ID'),
        'client_secret' => env('ZOHO_CRM_CLIENT_SECRET'),
        'redirect_uri' => env('ZOHO_CRM_REDIRECT_URI'),
        'scope' => env('ZOHO_CRM_SCOPE', 'ZohoCRM.modules.ALL,ZohoCRM.settings.ALL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Token Storage
    |--------------------------------------------------------------------------
    |
    | Configuration for token storage. Options: 'file', 'database'
    |
    */
    'token_storage' => [
        'type' => env('ZOHO_CRM_TOKEN_STORAGE', 'file'),
        'path' => storage_path('app/zoho-crm-tokens'),
        'table' => 'zoho_crm_tokens', // Used when type is 'database'
    ],

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    |
    | General API configuration settings
    |
    */
    'api' => [
        'timeout' => env('ZOHO_CRM_TIMEOUT', 30),
        'retry_attempts' => env('ZOHO_CRM_RETRY_ATTEMPTS', 3),
        'retry_delay' => env('ZOHO_CRM_RETRY_DELAY', 1000), // milliseconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Enable/disable logging for debugging purposes
    |
    */
    'logging' => [
        'enabled' => env('ZOHO_CRM_LOGGING_ENABLED', false),
        'level' => env('ZOHO_CRM_LOG_LEVEL', 'info'),
        'channel' => env('ZOHO_CRM_LOG_CHANNEL', 'single'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for caching API responses
    |
    */
    'cache' => [
        'enabled' => env('ZOHO_CRM_CACHE_ENABLED', true),
        'ttl' => env('ZOHO_CRM_CACHE_TTL', 3600), // seconds
        'prefix' => env('ZOHO_CRM_CACHE_PREFIX', 'zoho_crm_'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Configuration for API rate limiting
    |
    */
    'rate_limiting' => [
        'enabled' => env('ZOHO_CRM_RATE_LIMITING_ENABLED', true),
        'requests_per_minute' => env('ZOHO_CRM_REQUESTS_PER_MINUTE', 100),
    ],
];
