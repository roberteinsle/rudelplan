<?php

use App\Enums\RegistrationMode;

test('the start page is shown in German', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('lang="de"', false)
        ->assertSee(__('start.tagline', locale: 'de'));
});

test('a missing or wrong language setting never shows raw translation keys', function (string $value) {
    $previous = $_SERVER['APP_LOCALE'] ?? null;
    $_SERVER['APP_LOCALE'] = $_ENV['APP_LOCALE'] = $value;

    try {
        $config = require config_path('app.php');
    } finally {
        if ($previous === null) {
            unset($_SERVER['APP_LOCALE'], $_ENV['APP_LOCALE']);
        } else {
            $_SERVER['APP_LOCALE'] = $_ENV['APP_LOCALE'] = $previous;
        }
    }

    app()->setLocale($config['locale']);
    app('translator')->setFallback($config['fallback_locale']);

    $this->get('/')
        ->assertOk()
        ->assertSee(__('start.tagline', locale: 'de'))
        ->assertDontSee('start.tagline');
})->with(['empty' => '', 'English' => 'en', 'unknown' => 'xx']);

test('the health check answers', function () {
    $this->get('/up')->assertOk();
});

test('the app icons linked in the page exist', function () {
    $html = $this->get('/')->assertOk()->getContent();

    foreach (['favicon.svg', 'apple-touch-icon.png'] as $file) {
        expect($html)->toContain('href="/'.$file)
            ->and(filesize(public_path($file)))->toBeGreaterThan(0);
    }

    expect(filesize(public_path('favicon.ico')))->toBeGreaterThan(0);
});

test('the start page offers self-hosting and the way to an account that the operator allows', function (RegistrationMode $mode, ?string $route) {
    registration($mode, 'Zacharias');
    $response = $this->get('/')->assertOk()
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('href="'.config('app.source_url').'"', false)
        ->assertSee('href="'.config('app.manual_url').'"', false)
        ->assertSee(__('start.faq.access.'.$mode->value))
        ->assertDontSee('Zacharias');

    foreach (['register', 'invitation.request'] as $name) {
        $name === $route
            ? $response->assertSee('href="'.route($name).'"', false)
            : $response->assertDontSee('href="'.route($name).'"', false);
    }
})->with([[RegistrationMode::Open, 'register'], [RegistrationMode::Invite, 'invitation.request'], [RegistrationMode::Closed, null]]);

test('signed in people skip the start page', function () {
    $this->actingAs(organizer(trip())->user)->get('/')->assertRedirect('/reisen');
});

test('every text and picture on the start page exists', function () {
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->not->toMatch('~start\.[a-z_]+~');

    preg_match_all('~<x-phone [^>]*?image="(\w+)"|=> \'(einkauf|kosten)\'~', file_get_contents(resource_path('views/start.blade.php')), $matches);
    $images = array_unique(array_filter([...$matches[1], ...$matches[2]]));

    expect($images)->toHaveCount(4);
    foreach ($images as $image) {
        expect(resource_path("images/start/$image.webp"))->toBeFile();
    }
});

test('the legal pages are linked only when their addresses are set', function () {
    config(['app.legal_notice_url' => null, 'app.privacy_url' => '']);
    $this->get('/')->assertOk()->assertDontSee(__('legal.impressum.label'))->assertDontSee('>'.__('legal.datenschutz.label').'<', false);

    config(['app.legal_notice_url' => 'https://example.com/impressum', 'app.privacy_url' => 'https://example.com/datenschutz']);
    $this->get('/')->assertOk()
        ->assertSee('href="https://example.com/impressum"', false)
        ->assertSee('href="https://example.com/datenschutz"', false);
});

test('a legal address that is no web address is ignored', function (string $url) {
    config(['app.legal_notice_url' => $url]);
    $this->get('/')->assertOk()->assertDontSee(__('legal.impressum.label'));
})->with(['javascript:alert(1)', 'example.com/impressum', 'https://']);
