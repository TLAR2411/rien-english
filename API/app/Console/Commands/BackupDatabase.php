<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Saves a copy of the MySQL database: storage/app/private/backups/db-YYYY-MM-DD-HHMMSS.sql.gz,
 * and deletes copies older than config backup.keep_days. Runs every night (routes/console.php).
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Save a copy of the database (.sql.gz) and delete old copies';

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default'));
        if (($db['driver'] ?? null) !== 'mysql' && ($db['driver'] ?? null) !== 'mariadb') {
            $this->error('Only MySQL / MariaDB databases can be backed up with this command.');

            return self::FAILURE;
        }

        $disk = Storage::disk('local');
        $folder = config('backup.folder');
        $disk->makeDirectory($folder);
        $sqlPath = $disk->path("{$folder}/db-".now()->format('Y-m-d-His').'.sql');

        // The password goes in a private temporary file, never on the command line (others could see it)
        $credentials = tempnam(sys_get_temp_dir(), 'backup');
        chmod($credentials, 0600);
        file_put_contents($credentials, "[client]\nuser=\"{$db['username']}\"\npassword=\"{$db['password']}\"\nhost=\"{$db['host']}\"\nport=\"{$db['port']}\"\n");

        try {
            $result = Process::timeout(600)->run([
                config('backup.mysqldump'),
                "--defaults-extra-file={$credentials}",
                '--single-transaction', '--quick', '--routines', '--no-tablespaces',
                "--result-file={$sqlPath}",
                $db['database'],
            ]);
        } finally {
            @unlink($credentials);
        }

        if ($result->failed() || ! is_file($sqlPath)) {
            @unlink($sqlPath);
            $this->error('Backup failed: '.trim($result->errorOutput()));
            logger()->error('Database backup failed', ['error' => $result->errorOutput()]);

            return self::FAILURE;
        }

        $gzPath = $this->gzip($sqlPath);
        $this->info('Saved: '.$gzPath.' ('.round(filesize($gzPath) / 1024).' KB)');
        $this->deleteOld($disk, $folder);

        return self::SUCCESS;
    }

    /** file.sql → file.sql.gz (read in small parts, so a big database does not fill the memory). */
    private function gzip(string $sqlPath): string
    {
        $gzPath = "{$sqlPath}.gz";
        $in = fopen($sqlPath, 'rb');
        $out = gzopen($gzPath, 'wb6');
        while (! feof($in)) {
            gzwrite($out, fread($in, 1024 * 1024));
        }
        fclose($in);
        gzclose($out);
        unlink($sqlPath);

        return $gzPath;
    }

    private function deleteOld($disk, string $folder): void
    {
        $limit = now()->subDays(config('backup.keep_days'))->getTimestamp();

        foreach ($disk->files($folder) as $file) {
            if (str_starts_with(basename($file), 'db-') && $disk->lastModified($file) < $limit) {
                $disk->delete($file);
                $this->line("Deleted old backup: {$file}");
            }
        }
    }
}
