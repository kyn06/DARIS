<?php

return [

    // Google OAuth: "Sign in with Google" plus the per-user Calendar / Gmail /
    // Drive connection used for hearings, outbound mail and evidence storage.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Leave empty to derive from the current request URL.
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
        'hosted_domain' => '',
        'hosted_domains' => ['clsu2.edu.ph', 'clsu.edu.ph'],
        // Non-Google domains kept for local testing and manual account provisioning.
        'local_domains' => ['daris.local'],
        // Local-only Google account testing (e.g. "gmail.com"); never set in production.
        'testing_google_domains' => array_values(array_filter(array_map('trim', explode(',', (string) env('GOOGLE_TESTING_DOMAINS', ''))))),
        'verify_ssl' => (bool) env('GOOGLE_VERIFY_SSL', true),
        'calendar_scopes' => 'openid email https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/meetings.space.settings https://www.googleapis.com/auth/gmail.send https://www.googleapis.com/auth/drive.file',
        'calendar_redirect_uri' => env('GOOGLE_CALENDAR_REDIRECT_URI', ''),
        'event_duration_minutes' => 60,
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

];
