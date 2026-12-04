<?php

/*
|--------------------------------------------------------------------------
| Database backups (T42)
|--------------------------------------------------------------------------
| `php artisan backup:database` saves a copy of the database (a .sql.gz file)
| in storage/app/backups. The scheduler runs it every night (routes/console.php).
| Copy these files to another computer or cloud drive from time to time:
| a backup on the same server is lost if the server is lost.
*/

return [

    // Folder for the backup files (inside storage/app)
    'folder' => 'backups',

    // Backups older than this many days are deleted
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    // Time of the nightly backup (server time)
    'daily_at' => env('BACKUP_DAILY_AT', '02:00'),

    // The mysqldump program (full path if the server needs it)
    'mysqldump' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),

];
