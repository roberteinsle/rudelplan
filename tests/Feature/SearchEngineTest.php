<?php

use App\Models\User;

beforeEach(fn () => config(['app.url' => 'https://rudelplan.example.com', 'app.search_indexing' => true]));

test('the start page may be listed and describes itself', function () {
    $html = $this->get('/')->assertOk()
        ->assertDontSee('noindex')
        ->assertSee('<link rel="canonical" href="https://rudelplan.example.com/">', false)
        ->assertSee('<meta name="description" content="'.e(__('seo.description')).'">', false)
        ->assertSee('<meta property="og:image" content="https://rudelplan.example.com/og-image.png">', false)
        ->getContent();

    expect(getimagesize(public_path('og-image.png')))->toMatchArray([0 => 1200, 1 => 630]);

    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $match);
    $graph = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];

    expect(array_column($graph, '@type'))->toBe(['WebSite', 'WebApplication', 'FAQPage'])
        ->and($graph[1]['url'])->toBe('https://rudelplan.example.com/')
        ->and($graph[1]['featureList'])->toHaveCount(3)
        ->and($graph[1])->not->toHaveKeys(['aggregateRating', 'review'])
        ->and($graph[2]['mainEntity'])->toHaveCount(count(__('start.faq.items')) + 1);

    // Search engines only accept questions that visitors can read as well
    foreach ($graph[2]['mainEntity'] as $question) {
        expect($html)->toContain(e($question['name']))->toContain(e($question['acceptedAnswer']['text']));
    }
});

test('a name with markup cannot break out of the structured data', function () {
    config(['app.name' => '</script><script>alert(1)</script>']);

    $this->get('/')->assertOk()->assertDontSee('<script>alert(1)', false);
});

test('the files for crawlers list only the start page and set no cookies', function () {
    $trip = trip();

    $robots = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8');
    expect($robots->getContent())->toBe("User-agent: *\nDisallow:\n\nSitemap: https://rudelplan.example.com/sitemap.xml\n");

    $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');
    $xml = simplexml_load_string($sitemap->getContent());
    expect($xml->url)->toHaveCount(1)->and((string) $xml->url->loc)->toBe('https://rudelplan.example.com/');

    $llms = $this->get('/llms.txt')->assertOk()->assertSee('# '.config('app.name'))->assertSee('https://rudelplan.example.com/');

    foreach ([$robots, $sitemap, $llms] as $response) {
        expect($response->headers->getCookies())->toBe([])
            ->and($response->getContent())->not->toContain('seo.')->not->toContain($trip->invite_token)
            ->not->toMatch('~/(einladung|einladung-anfragen|zugang|reisen|anmelden|starten|konto|verwaltung)~');
    }
});

test('addresses never come from the request', function (string $path) {
    $this->get('http://evil.example.net'.$path)->assertOk()->assertDontSee('evil.example.net/sitemap')
        ->assertSee('https://rudelplan.example.com/')->assertDontSee('content="http://evil', false);
})->with(['/', '/robots.txt', '/sitemap.xml', '/llms.txt']);

test('indexing can be switched off', function () {
    config(['app.search_indexing' => false]);

    $this->get('/')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
    $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap');
    $this->get('/sitemap.xml')->assertNotFound();
    $this->get('/llms.txt')->assertNotFound();
});

test('private pages are never listed', function () {
    $trip = trip();
    $noindex = '<meta name="robots" content="noindex">';

    foreach (['/einladung-anfragen', '/anmelden', '/zugang/'.str_repeat('0', 64), '/einladung/'.$trip->invite_token, '/einladung/'.str_repeat('0', 64)] as $path) {
        $this->get($path)->assertSee($noindex, false)->assertDontSee('ld+json', false);
    }

    $this->get('/verwaltung/anmelden')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $this->actingAs(User::query()->sole());
    foreach (['/konto', '/reisen', "/reisen/{$trip->public_id}", "/reisen/{$trip->public_id}/kosten"] as $path) {
        $this->get($path)->assertOk()->assertSee($noindex, false);
    }
});
