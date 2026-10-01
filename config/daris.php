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
