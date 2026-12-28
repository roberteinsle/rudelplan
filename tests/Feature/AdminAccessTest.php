<?php

use App\Models\User;

beforeEach(fn () => config(['app.admin_email' => 'admin@example.com']));

test('guests cannot open the admin area', function () {
    $this->get('/admin')->assertRedirect('/anmelden');
});

test('the configured admin can open the admin area', function () {
    $this->actingAs(User::factory()->create(['email' => 'admin@example.com']))
        ->get('/admin')
        ->assertOk();
});

test('other users cannot open the admin area', function () {
    $this->actingAs(User::factory()->create(['email' => 'erika@example.com']))
        ->get('/admin')
        ->assertForbidden();
});

test('nobody is admin while no admin e-mail is configured', function () {
    config(['app.admin_email' => null]);

    $this->actingAs(User::factory()->create(['email' => 'admin@example.com']))
        ->get('/admin')
        ->assertForbidden();
});

test('people without an e-mail address cannot open the admin area', function () {
    $this->actingAs(User::factory()->guest()->create())->get('/admin')->assertForbidden();
});
