<?php

return [

    /*
    | Public root used for links inside outgoing emails. Emails must never infer
    | a base path from the current request, so this is configured explicitly.
    */
    'mail_public_url' => env('DARIS_MAIL_PUBLIC_URL', env('APP_URL')),

    // Per-message SMTP timeout and the total time one request may spend mailing.
    'mail_timeout' => (int) env('DARIS_MAIL_TIMEOUT', 4),
    'mail_request_budget' => (int) env('DARIS_MAIL_REQUEST_BUDGET', 8),

    // Current Terms of Service / Privacy Notice version. Signed-in users acknowledge it once;
    // changing this value asks everyone to acknowledge the new version on their next page view.
    'terms_version' => '2026-10-04',

    // Encrypt personal information and confidential case text on write
    // (App\Support\FieldEncryption). Reads always decrypt, so this can be
    // switched on only after the encryption migration has been tested.
    'field_encryption' => (bool) env('DARIS_FIELD_ENCRYPTION', false),

    // Hours a respondent invitation / activation link stays valid.
    'invitation_valid_hours' => 72,

    // Encrypted system backups (Head of SDRU > Settings > Backup).
    'backup_path' => env('DARIS_BACKUP_PATH', storage_path('app/private/backups')),

    // Full path to mysqldump(.exe); the mysql client is looked up beside it.
    // Leave empty to search the usual XAMPP/WAMP/Laragon locations.
    'mysqldump_path' => env('DARIS_MYSQLDUMP_PATH', ''),

    // MaxMind GeoLite2 database used to label login-session locations.
    'geoip_database' => env('DARIS_GEOIP_DATABASE', storage_path('app/GeoLite2-City.mmdb')),

];
