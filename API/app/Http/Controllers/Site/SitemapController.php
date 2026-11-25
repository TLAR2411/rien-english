<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Learning\Lesson;
use Illuminate\Http\Response;

/**
 * sitemap.xml for Google (T41): the home page, the lesson list, every published lesson,
 * the "About" page (T74) and the privacy policy.
 * The links point to the website (FRONTEND_URL in .env). The website's robots.txt tells
 * Google where this file is (WEB: VITE_API_URL/sitemap.xml).
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $site = rtrim((string) config('app.frontend_url'), '/');

        $lessons = Lesson::visible()->select(['id', 'slug', 'updated_at'])->latest('updated_at')->get();

        $pages = [
            ['loc' => "{$site}/", 'lastmod' => $lessons->first()?->updated_at],
            ['loc' => "{$site}/lessons", 'lastmod' => $lessons->first()?->updated_at],
            ...$lessons->map(fn (Lesson $lesson) => [
                'loc' => "{$site}/lessons/".rawurlencode($lesson->slug),
                'lastmod' => $lesson->updated_at,
            ]),
            ['loc' => "{$site}/games/typing-fight", 'lastmod' => null],
            ['loc' => "{$site}/about", 'lastmod' => null],
            ['loc' => "{$site}/privacy", 'lastmod' => null],
        ];

        return response()
            ->view('sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
