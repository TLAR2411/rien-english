<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\BranchContext::class);

        // AI check of writings: real Claude or a free sample result (config learning.writing.ai.driver)
        $this->app->bind(
            \App\Services\Learning\WritingAi\WritingChecker::class,
            fn () => config('learning.writing.ai.driver') === 'claude'
                ? new \App\Services\Learning\WritingAi\ClaudeWritingChecker
                : new \App\Services\Learning\WritingAi\FakeWritingChecker,
        );

        // Speaking practice (T97): real Azure scores or free sample scores (config learning.speaking.driver)
        $this->app->bind(
            \App\Services\Learning\Speaking\PronunciationAssessor::class,
            fn () => config('learning.speaking.driver') === 'fake'
                ? new \App\Services\Learning\Speaking\FakePronunciationAssessor
                : new \App\Services\Learning\Speaking\AzurePronunciationAssessor,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Real website behind HTTPS: every link Laravel makes starts with https://
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Passport::ignoreRoutes();
        Passport::enablePasswordGrant();

        // Lifetimes live in config/passport.php (override in .env)
        $life = config('passport.lifetimes');
        Passport::tokensExpireIn(Carbon::now()->addMinutes($life['access_minutes'] ?? 60));
        Passport::refreshTokensExpireIn(Carbon::now()->addDays($life['refresh_days'] ?? 30));
        Passport::personalAccessTokensExpireIn(Carbon::now()->addHours($life['personal_hours'] ?? 12));

        // No N+1 queries: a relation used without ->with() / ->load() fails the tests,
        // and is written to the log on a local computer (production: allowed, no check).
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation) {
            if ($this->app->runningUnitTests()) {
                throw new LazyLoadingViolationException($model, $relation);
            }
            logger()->warning('N+1 query: '.$model::class."::{$relation} was loaded lazily.");
        });

        // "Report a mistake": per logged-in user, or per internet address for visitors.
        // Named, so it does not share a counter with the site's 120-per-minute limit.
        RateLimiter::for('mistake-reports', fn (Request $request) => Limit::perMinute(config('learning.reports.per_minute'))
            ->by($request->user('api')?->id ?: $request->ip()));

        // Password rule for sign-up and "set a new password"
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        Builder::macro('getPaginate', function ($limit = 15, $columns = ['*'], $pageName = 'page', $page = null) {
            /** @var \Illuminate\Database\Eloquent\Builder $this */
            $limit = (int) ($limit ?: 15);

            if ($limit === -1) {
                // getCountForPagination() correctly computes totals on queries with groupBy()
                $total = (clone $this)->getCountForPagination();
                $perPage = max($total, 1);
            } else {
                $perPage = $limit > 0 ? $limit : 15;
            }

            return $this->paginate($perPage, $columns, $pageName, $page);
        });
    }
}
