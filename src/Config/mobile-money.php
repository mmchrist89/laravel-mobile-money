<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Provider
    |--------------------------------------------------------------------------
    |
    | Le fournisseur par défaut à utiliser (mtn ou airtel)
    |
    */
    'default' => env('MOBILE_MONEY_DEFAULT_PROVIDER', 'mtn'),

    /*
    |--------------------------------------------------------------------------
    | MTN Mobile Money Configuration
    |--------------------------------------------------------------------------
    */
    'mtn' => [
        'enabled' => env('MTN_ENABLED', true),
        'environment' => env('MTN_ENVIRONMENT', 'sandbox'), // sandbox ou production
        'currency' => env('MTN_CURRENCY', 'EUR'),
        'country' => env('MTN_COUNTRY', 'CM'), // Code pays (CM, UG, GH, etc.)
        
        // API Credentials
        'api_user' => env('MTN_API_USER'),
        'api_key' => env('MTN_API_KEY'),
        'subscription_key' => env('MTN_SUBSCRIPTION_KEY'),
        'collection_subscription_key' => env('MTN_COLLECTION_SUBSCRIPTION_KEY'),
        'disbursement_subscription_key' => env('MTN_DISBURSEMENT_SUBSCRIPTION_KEY'),
        
        // URLs
        'base_url' => env('MTN_BASE_URL', 'https://sandbox.momodeveloper.mtn.com'),
        
        // Callback URL
        'callback_url' => env('MTN_CALLBACK_URL', null),
        
        // Timeout
        'timeout' => env('MTN_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Airtel Money Configuration
    |--------------------------------------------------------------------------
    */
    'airtel' => [
        'enabled' => env('AIRTEL_ENABLED', true),
        'environment' => env('AIRTEL_ENVIRONMENT', 'staging'), // staging ou production
        'currency' => env('AIRTEL_CURRENCY', 'XAF'),
        'country' => env('AIRTEL_COUNTRY', 'CM'), // Code pays
        
        // API Credentials
        'client_id' => env('AIRTEL_CLIENT_ID'),
        'client_secret' => env('AIRTEL_CLIENT_SECRET'),
        'pin' => env('AIRTEL_PIN'),
        
        // URLs
        'base_url' => env('AIRTEL_BASE_URL', 'https://openapiuat.airtel.africa'),
        
        // Callback URL
        'callback_url' => env('AIRTEL_CALLBACK_URL', null),
        
        // Timeout
        'timeout' => env('AIRTEL_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    */
    'database' => [
        'transactions_table' => 'mobile_money_transactions',
        'connection' => env('MOBILE_MONEY_DB_CONNECTION', null),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    */
    'logging' => [
        'enabled' => env('MOBILE_MONEY_LOGGING', true),
        'channel' => env('MOBILE_MONEY_LOG_CHANNEL', 'stack'),
    ],
];
