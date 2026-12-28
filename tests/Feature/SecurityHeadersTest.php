<?php

use App\Models\User;

test('pages carry the security headers', function () {
    $response = $this->get('/')->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeaderMissing('Strict-Transport-Security');

    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self';")->not->toContain('unsafe');
});

test('HTTPS behind the proxy is recognized', function () {
    $this->get('/', ['X-Forwarded-Proto' => 'https'])->assertHeader('Strict-Transport-Security');
});

test('visitors cannot invent their address', function () {
    $this->get('/', ['X-Forwarded-For' => '203.0.113.7']);

    expect(request()->ip())->toBe('127.0.0.1');
});

test('the admin area loads nothing from other servers', function () {
    config(['app.admin_email' => 'admin@example.com']);

    $this->actingAs(User::factory()->create(['email' => 'admin@example.com']))->get('/admin')
        ->assertOk()->assertDontSee('ui-avatars.com')->assertDontSee('fonts.bunny.net');
});
