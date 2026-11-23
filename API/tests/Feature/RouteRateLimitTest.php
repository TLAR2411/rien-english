<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Laravel counts every "throttle:N,M" limit in ONE shared box per visitor (or per user),
 * so opening lesson pages could use up the sign-up limit. Each limit needs its own
 * name: "throttle:N,M,name". This test stops a route from being added without one.
 */
class RouteRateLimitTest extends TestCase
{
    public function test_every_numbered_rate_limit_has_its_own_name(): void
    {
        $missing = [];

        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (! is_string($middleware) || ! str_starts_with($middleware, 'throttle:')) {
                    continue;
                }

                $params = explode(',', substr($middleware, strlen('throttle:')));
                $usesNumbers = is_numeric($params[0]); // "throttle:name" (a named limiter) is fine

                if ($usesNumbers && blank($params[2] ?? null)) {
                    $missing[] = implode('|', $route->methods()).' '.$route->uri().'  ('.$middleware.')';
                }
            }
        }

        $this->assertSame([], $missing, "These limits need a name, e.g. throttle:5,1,signup:\n".implode("\n", $missing));
    }
}
