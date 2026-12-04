<?php

return [

    // Used by AuthController to call the app's own /oauth/token
    'passport' => [
        'oauth_url' => env('OAUTH_URL'),
        'client_id' => env('PASSPORT_CLIENT_ID'),
        'client_secret' => env('PASSPORT_CLIENT_SECRET'),
    ],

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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Claude API — AI check of student writing (config/learning.php → writing.ai)
    // Student Telegram bot (T72): "Connect Telegram" in Me, daily reminders (T73).
    // Made with @BotFather. Off when the token or the username is empty.
    'telegram_student' => [
        'token' => env('TELEGRAM_STUDENT_BOT_TOKEN'),
        'username' => env('TELEGRAM_STUDENT_BOT_USERNAME'),
        // Telegram sends this back with every message (header X-Telegram-Bot-Api-Secret-Token)
        'webhook_secret' => env('TELEGRAM_STUDENT_WEBHOOK_SECRET'),
        // Minutes a "Connect Telegram" link works
        'link_minutes' => 15,
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
    ],

    // Speaking practice (T97): Azure AI Speech → Pronunciation Assessment
    'azure_speech' => [
        'key' => env('AZURE_SPEECH_KEY'),
        // The region of your Speech resource, e.g. southeastasia (Singapore — closest to Cambodia)
        'region' => env('AZURE_SPEECH_REGION', 'southeastasia'),
    ],

];
