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

    'brevo' => [
    'key' => env('BREVO_API_KEY'),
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
 'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        'api_redirect' => env('GOOGLE_API_REDIRECT_URI'),


            // Flutter Linux Desktop OAuth
        'desktop_client_id' => env('GOOGLE_DESKTOP_CLIENT_ID'),
        'desktop_client_secret' => env('GOOGLE_DESKTOP_CLIENT_SECRET'),
    ],

    

   'esewa' => [
        'merchant_code' => env('ESEWA_PRODUCT_CODE'), 
        'secret_key' => env('ESEWA_SECRET_KEY'),
    'url' => env(
        'ESEWA_URL',
        'https://rc-epay.esewa.com.np/api/epay/main/v2/form'
    ),
    'status_url' => env(
        'ESEWA_STATUS_URL',
        'https://rc.esewa.com.np/api/epay/transaction/status/'
    ),
],
    'bank' => [
    'url' => env('BANK_URL', '#'),
    'name' => env('BANK_NAME'),
    'account_name' => env('BANK_ACCOUNT_NAME'),
    'account_number' => env('BANK_ACCOUNT_NUMBER'),
    'branch' => env('BANK_BRANCH'),
    'qr_image_url' => env('BANK_QR_IMAGE_URL'),
],

];

