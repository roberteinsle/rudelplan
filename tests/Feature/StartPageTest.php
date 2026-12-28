<?php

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

test('the start page links to the source code', function () {
    config(['app.source_url' => 'https://example.com/source']);

    $this->get('/')->assertSee('https://example.com/source');
});

test('the health check answers', function () {
    $this->get('/up')->assertOk();
});
