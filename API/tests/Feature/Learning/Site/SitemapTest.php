<?php

namespace Tests\Feature\Learning\Site;

use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T41 — sitemap.xml lists the website pages and only published lessons. */
class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_only_published_lessons_with_website_links(): void
    {
        config(['app.frontend_url' => 'https://rien.example/']);
        Lesson::factory()->create(['slug' => 'to-be-am-is-are']);
        Lesson::factory()->draft()->create(['slug' => 'draft-lesson']);
        Lesson::factory()->for(Course::factory()->draft())->create(['slug' => 'in-a-draft-course']);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $links = array_map(fn ($url) => (string) $url->loc, iterator_to_array($xml->url, false));

        $this->assertSame([
            'https://rien.example/',
            'https://rien.example/lessons',
            'https://rien.example/lessons/to-be-am-is-are',
            'https://rien.example/games/typing-fight',
            'https://rien.example/about',
            'https://rien.example/privacy',
        ], $links);
        $this->assertNotEmpty((string) $xml->url[2]->lastmod);
    }
}
