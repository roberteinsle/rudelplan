<?php

test('the start page is shown in German', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('lang="de"', false)
        ->assertSee(__('start.tagline', locale: 'de'));
});

test('the start page links to the source code', function () {
    config(['app.source_url' => 'https://example.com/source']);

    $this->get('/')->assertSee('https://example.com/source');
});

test('the health check answers', function () {
    $this->get('/up')->assertOk();
});
