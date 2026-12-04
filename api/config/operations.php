<?php

return [
    'backup_key' => env('ADDAR_BACKUP_KEY'),
    'backup_directory' => env('ADDAR_BACKUP_DIRECTORY') ?: storage_path('app/private/backups'),
    'report_email' => env('ADDAR_REPORT_EMAIL'),
    'pg_dump' => env('ADDAR_PG_DUMP', 'pg_dump'),
    'pg_restore' => env('ADDAR_PG_RESTORE', 'pg_restore'),
    'createdb' => env('ADDAR_CREATEDB', 'createdb'),
    'dropdb' => env('ADDAR_DROPDB', 'dropdb'),
    'restore_host' => env('ADDAR_RESTORE_HOST'),
    'restore_port' => env('ADDAR_RESTORE_PORT', '5432'),
    'restore_user' => env('ADDAR_RESTORE_USER'),
    'restore_password' => env('ADDAR_RESTORE_PASSWORD'),
];
