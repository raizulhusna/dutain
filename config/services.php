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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'digiflazz' => [
        'username' => env('DIGIFLAZZ_USERNAME'),
        'api_key' => env('DIGIFLAZZ_API_KEY'),
        'base_url' => 'https://api.digiflazz.com/v1',
        'testing' => env('DIGIFLAZZ_TESTING', false),
    ],

    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY'),
        'project_id' => env('FCM_PROJECT_ID'),
        'service_account_json' => env('FCM_SERVICE_ACCOUNT_JSON'),
    ],

    'onixpayz' => [
        'api_key' => env('ONIXPAYZ_API_KEY'),
        'webhook_secret' => env('ONIXPAYZ_WEBHOOK_SECRET'),
        'base_url' => env('ONIXPAYZ_BASE_URL', 'https://onixpayz.com/api/v1'),
    ],

    'otpid' => [
        'api_key' => env('OTPID_API_KEY'),
        'brand' => env('OTPID_BRAND', 'Modipay'),
    ],

    'whapify' => [
        'base_url' => env('WHAPIFY_BASE_URL', 'https://whapify.id/api'),
        'secret' => env('WHAPIFY_SECRET'),
        'account' => env('WHAPIFY_ACCOUNT'),
        'timeout' => env('WHAPIFY_TIMEOUT', 15),
    ],

    'loketbayar' => [
        'username' => env('LOKETBAYAR_USERNAME'),
        'password' => env('LOKETBAYAR_PASSWORD'),
        'base_url' => env('LOKETBAYAR_BASE_URL', 'https://api.loketbayar.co.id/v1'),
    ],
];
