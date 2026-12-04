<?php

namespace Tests\Feature\Launch;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

/** T42 — launch: database backups, scheduled tasks, the launch check. */
class LaunchTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_saves_a_gzip_copy_and_deletes_old_ones(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->put('backups/db-2020-01-01-020000.sql.gz', 'old');
        touch($disk->path('backups/db-2020-01-01-020000.sql.gz'), now()->subDays(30)->getTimestamp());
        $disk->put('backups/notes.txt', 'not a backup');
        touch($disk->path('backups/notes.txt'), now()->subDays(30)->getTimestamp());

        // A pretend mysqldump that writes a small SQL file where it is told to
        Process::fake(function ($process) {
            $file = collect($process->command)->first(fn ($part) => str_starts_with($part, '--result-file='));
            file_put_contents(substr($file, strlen('--result-file=')), 'CREATE TABLE `lessons` (id int);');

            return Process::result();
        });

        $this->artisan('backup:database')->assertSuccessful();

        $files = collect($disk->files('backups'));
        $backup = $files->first(fn ($file) => str_ends_with($file, '.sql.gz') && ! str_contains($file, '2020'));
        $this->assertNotNull($backup);
        $this->assertSame('CREATE TABLE `lessons` (id int);', gzdecode($disk->get($backup)));
        $this->assertFalse($disk->exists('backups/db-2020-01-01-020000.sql.gz'), 'old backup deleted');
        $this->assertTrue($disk->exists('backups/notes.txt'), 'other files are kept');

        // The password is never on the command line
        Process::assertRan(fn ($process) => ! str_contains(implode(' ', $process->command), (string) config('database.connections.mysql.password') ?: 'never-empty')
            && collect($process->command)->contains(fn ($part) => str_starts_with($part, '--defaults-extra-file=')));
    }

    public function test_a_failed_backup_says_so(): void
    {
        Storage::fake('local');
        Process::fake(fn () => Process::result(errorOutput: 'Access denied', exitCode: 2));

        $this->artisan('backup:database')->expectsOutputToContain('Backup failed: Access denied')->assertFailed();
        $this->assertEmpty(Storage::disk('local')->files('backups'));
    }

    public function test_backup_token_clean_up_and_jobs_are_scheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode("\n");

        $this->assertStringContainsString('backup:database', $commands);
        $this->assertStringContainsString('passport:purge', $commands);
        $this->assertStringContainsString('queue:work', $commands);
    }

    public function test_launch_check_fails_on_a_debug_server_and_passes_the_settings_of_a_real_one(): void
    {
        Process::fake();

        [$code, $output] = $this->launchCheck();
        $this->assertSame(1, $code);
        $this->assertStringContainsString('✗ APP_DEBUG is off', $output);

        config([
            'app.debug' => false,
            'app.url' => 'https://api.ollo.example', 'app.frontend_url' => 'https://ollo.example',
            'cors.allowed_origins' => ['https://ollo.example'],
            'mail.default' => 'smtp', 'learning.writing.ai.driver' => 'off',
        ]);
        $this->app['env'] = 'production';

        [, $output] = $this->launchCheck();
        foreach (['APP_ENV is production', 'APP_DEBUG is off', 'APP_URL uses https://', 'FRONTEND_URL uses https://',
            'Only the website may call the API (CORS)', 'Email is really sent', 'AI writing check: off'] as $check) {
            $this->assertStringContainsString("✓ {$check}", $output);
        }
    }

    /** [exit code, text] of `php artisan app:launch-check` */
    private function launchCheck(): array
    {
        $buffer = new BufferedOutput;
        $code = Artisan::call('app:launch-check', [], $buffer);

        return [$code, $buffer->fetch()];
    }
}
