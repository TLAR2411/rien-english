<?php

namespace App\Console\Commands;

use App\Models\Auth\Role;
use App\Models\Learning\Lesson;
use App\Models\Learning\PlacementQuestion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Launch check (T42): run on the real server before (and after) going live.
 *   php artisan app:launch-check
 * ✓ = good · ! = check it (may be fine) · ✗ = must fix before launch.
 * Exit code 1 when anything must be fixed.
 */
class LaunchCheck extends Command
{
    protected $signature = 'app:launch-check';

    protected $description = 'Check that the server is ready for the real website (debug off, HTTPS, backups …)';

    private const OK = 'ok';

    private const WARN = 'warn';

    private const FAIL = 'fail';

    /** @var array<int, array{0: string, 1: string, 2: string}> [status, check, tip] */
    private array $rows = [];

    public function handle(): int
    {
        $this->settings();
        $this->database();
        $this->files();
        $this->services();
        $this->content();

        foreach ($this->rows as [$status, $check, $tip]) {
            $mark = match ($status) {
                self::OK => '<fg=green>✓</>',
                self::WARN => '<fg=yellow>!</>',
                default => '<fg=red>✗</>',
            };
            $this->line("{$mark} {$check}".($status === self::OK || $tip === '' ? '' : "\n    → {$tip}"));
        }

        $fails = collect($this->rows)->where(0, self::FAIL)->count();
        $warns = collect($this->rows)->where(0, self::WARN)->count();
        $this->newLine();
        $fails
            ? $this->error("{$fails} thing(s) must be fixed before launch, {$warns} to check.")
            : $this->info("Ready to launch. {$warns} thing(s) to check.");

        return $fails ? self::FAILURE : self::SUCCESS;
    }

    private function check(bool $good, string $check, string $tip, string $otherwise = self::FAIL): void
    {
        $this->rows[] = [$good ? self::OK : $otherwise, $check, $tip];
    }

    private function settings(): void
    {
        $this->check(app()->isProduction(), 'APP_ENV is production', 'Set APP_ENV=production in API/.env.');
        $this->check(! config('app.debug'), 'APP_DEBUG is off', 'Set APP_DEBUG=false in API/.env (otherwise errors show secret details to visitors).');
        $this->check(filled(config('app.key')), 'APP_KEY is set', 'Run: php artisan key:generate');
        $this->check(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL uses https://', 'Set APP_URL=https://… (the API address).');
        $this->check(str_starts_with((string) config('app.frontend_url'), 'https://'), 'FRONTEND_URL uses https://', 'Set FRONTEND_URL=https://… (the website address; used in emails and the sitemap).');
        $this->check(! in_array('*', config('cors.allowed_origins'), true), 'Only the website may call the API (CORS)', 'Set CORS_ALLOWED_ORIGINS=https://… (the website address).');
        $this->check(config('logging.default') === 'daily' || config('logging.channels.stack.channels') === ['daily'], 'Error log: one file per day', 'Set LOG_CHANNEL=daily (old log files are deleted after LOG_DAILY_DAYS days).', self::WARN);
        $this->check(config('logging.channels.daily.level') !== 'debug', 'Log level is not "debug"', 'Set LOG_LEVEL=warning (debug logs are big and may hold private data).', self::WARN);
        $this->check(! in_array(config('mail.default'), ['log', 'array'], true), 'Email is really sent', 'Set MAIL_MAILER=smtp and the MAIL_* values (needed for "Forgot password").');
        $this->check(config('queue.default') !== 'sync', 'Background jobs use a queue', 'Set QUEUE_CONNECTION=database (the AI writing check runs in the background).', self::WARN);
        $this->check(app()->configurationIsCached() && app()->routesAreCached(), 'Settings and routes are cached (fast)', 'Run: php artisan optimize (again after every change of .env or code).', self::WARN);

        $ai = config('learning.writing.ai.driver');
        $this->check($ai !== 'fake', "AI writing check: {$ai}", 'WRITING_AI_DRIVER=fake gives students SAMPLE results. Use claude (with ANTHROPIC_API_KEY) or off.');
        if ($ai === 'claude') {
            $this->check(filled(config('services.anthropic.key')), 'Anthropic API key is set', 'Set ANTHROPIC_API_KEY in API/.env, or WRITING_AI_DRIVER=off.');
        }
    }

    private function database(): void
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->check(false, 'Database connection', 'Check the DB_* values in API/.env: '.$e->getMessage());

            return;
        }
        $this->check(true, 'Database connection', '');

        Artisan::call('migrate:status', ['--pending' => true]);
        $pending = str_contains(Artisan::output(), 'Pending');
        $this->check(! $pending, 'All database updates are done', 'Run: php artisan migrate --force');

        $roles = Role::whereIn('name', ['admin', 'teacher', 'student'])->pluck('name');
        $this->check($roles->count() === 3, 'Roles admin, teacher, student exist', 'Run: php artisan db:seed --force (first install only).');
        $admins = Role::where('name', 'admin')->first()?->users()->count() ?? 0;
        $this->check($admins > 0, 'There is an admin account', 'Create an admin user (see DEPLOY.md).');

        $client = DB::table('oauth_clients')->where('password_client', true)->where('revoked', false)->exists();
        $this->check($client, 'Login client exists (Passport)', 'Run: php artisan passport:client --password, then put its id in WEB/.env VITE_CLIENT_ID.');
    }

    private function files(): void
    {
        $keys = filled(config('passport.private_key')) || is_file(storage_path('oauth-private.key'));
        $this->check($keys, 'Login keys exist (Passport)', 'Run: php artisan passport:keys');
        $this->check(is_link(public_path('storage')) || is_dir(public_path('storage')), 'Uploaded files can be opened (storage link)', 'Run: php artisan storage:link');
        $this->check(is_writable(storage_path('logs')) && is_writable(storage_path('app')), 'storage/ folder is writable', 'Give the web server user write access to API/storage and API/bootstrap/cache.');
        $this->check(function_exists('imagewebp'), 'Images can be saved as WebP (PHP GD)', 'Install PHP GD with WebP support (e.g. apt install php-gd).');

        $disk = Storage::disk('local');
        $latest = collect($disk->exists(config('backup.folder')) ? $disk->files(config('backup.folder')) : [])
            ->map(fn ($file) => $disk->lastModified($file))
            ->max();
        $this->check(
            $latest && $latest > now()->subDays(2)->getTimestamp(),
            'A database backup was made in the last 2 days',
            'Run: php artisan backup:database — and add the scheduler cron line (DEPLOY.md) so it runs every night.',
            self::WARN,
        );
    }

    private function services(): void
    {
        $dump = Process::run([config('backup.mysqldump'), '--version']);
        $this->check($dump->successful(), 'mysqldump is installed (for backups)', 'Install the MySQL client, or set BACKUP_MYSQLDUMP_PATH.');
    }

    private function content(): void
    {
        $lessons = Lesson::visible()->count();
        $this->check($lessons > 0, "{$lessons} published lesson(s)", 'Publish lessons in Admin → Lessons (sample lessons stay drafts until a teacher checks them).', self::WARN);
        $this->check(PlacementQuestion::count() > 0, 'Placement test questions exist', 'Run: php artisan db:seed --class="Database\Seeders\Learning\PlacementTestSeeder" --force', self::WARN);
    }
}
