<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
     * Bank account that receives ticket payments, drawn as a VietQR code
     * (img.vietqr.io). `bank` is the bank's short name or BIN, e.g. VCB, MB, 970436.
     */
    'vietqr' => [
        'bank' => env('VIETQR_BANK'),
        'account' => env('VIETQR_ACCOUNT'),
        'account_name' => env('VIETQR_ACCOUNT_NAME'),
    ],

    /*
     * SePay webhook (POST /sepay/webhook). The API key chosen when creating the
     * webhook on my.sepay.vn; empty refuses every call.
     */
    'sepay' => [
        'webhook_key' => env('SEPAY_WEBHOOK_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
