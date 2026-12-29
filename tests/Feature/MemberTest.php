<?php

use App\Models\Member;
use App\Models\Party;
use App\Models\User;

test('the organizer adds couples and families in one go', function () {
    $trip = trip();
    $this->actingAs(organizer($trip)->user)
        ->post("/reisen/{$trip->public_id}/gruppe", ['adults' => 'Lena &  Tom', 'children' => 'Ida, Ben und Mia'])->assertSessionHasNoErrors();

    $family = $trip->members()->whereNotNull('party_id')->get();
    expect($family->pluck('name')->all())->toBe(['Lena', 'Tom', 'Ida', 'Ben', 'Mia'])
        ->and($family->pluck('party_id')->unique())->toHaveCount(1)
        ->and($family->where('is_child', true)->pluck('shares_costs')->unique()->all())->toBe([false])
        ->and($family->where('is_child', false)->pluck('shares_costs')->unique()->all())->toBe([true]);

    $this->post("/reisen/{$trip->public_id}/gruppe", ['adults' => 'lena'])->assertSessionHasErrors('adults');
    $this->post("/reisen/{$trip->public_id}/gruppe", ['adults' => 'Kim, Kim'])->assertSessionHasErrors('adults');
    $this->post("/reisen/{$trip->public_id}/gruppe", ['adults' => ' , '])->assertSessionHasErrors('adults');
});

test('parents add their own children', function () {
    $trip = trip();
    $max = member($trip, 'Max');

    $this->actingAs($max->user)->post("/reisen/{$trip->public_id}/kinder", ['children' => 'Ida'])->assertSessionHasNoErrors();
    $this->post("/reisen/{$trip->public_id}/gruppe", ['adults' => 'Kim'])->assertForbidden();

    expect($trip->members()->where('name', 'Ida')->sole()->party_id)->toBe($max->refresh()->party_id)->not->toBeNull();
});

test('people change themselves and the children of their family, but nobody else', function () {
    $trip = trip();
    [$max, $kim] = [member($trip, 'Max'), member($trip, 'Kim')];
    $child = Member::factory()->child()->for($trip)->create(['name' => 'Ida']);
    together($max, $child);
    $path = fn (Member $member) => "/reisen/{$trip->public_id}/personen/{$member->public_id}";

    $this->actingAs($max->user);
    $this->put($path($max), ['name' => 'Maximilian'])->assertRedirect();
    $this->put($path($child), ['name' => 'Ida', 'shares_costs' => '1'])->assertRedirect();
    $this->put($path($kim), ['name' => 'X'])->assertForbidden();
    $this->put($path($kim).'/ernaehrung', ['diet_style' => 'vegan'])->assertForbidden();
    $this->get($path($kim).'/ernaehrung')->assertForbidden();
    $this->delete($path($kim))->assertForbidden();
    $this->post($path($kim).'/zugang')->assertForbidden();

    expect($max->refresh()->name)->toBe('Maximilian')
        ->and($child->refresh()->shares_costs)->toBeTrue()
        ->and($kim->refresh()->name)->toBe('Kim');
});

test('adults always share the costs', function () {
    $trip = trip();
    $max = member($trip, 'Max');

    $this->actingAs($max->user)->put("/reisen/{$trip->public_id}/personen/{$max->public_id}", ['name' => 'Max', 'shares_costs' => '0']);

    expect($max->refresh()->shares_costs)->toBeTrue();
});

test('couples can be formed and separated', function () {
    $trip = trip();
    [$max, $kim] = [member($trip, 'Max'), member($trip, 'Kim')];
    $path = "/reisen/{$trip->public_id}/personen/{$max->public_id}";
    $this->actingAs($max->user);

    $this->put($path, ['name' => 'Max', 'with' => (string) $kim->id]);
    expect($max->refresh()->party_id)->not->toBeNull()->toBe($kim->refresh()->party_id);

    $this->put($path, ['name' => 'Max', 'with' => '']);
    expect($max->refresh()->party_id)->toBeNull()->and($kim->refresh()->party_id)->toBeNull()->and(Party::count())->toBe(0);

    $this->put($path, ['name' => 'Max', 'with' => (string) organizer(trip())->id])->assertSessionHasErrors('with');
});

test('diet details are encrypted and visible to the group', function () {
    $trip = trip();
    $max = member($trip, 'Max');
    $this->actingAs($max->user)
        ->put("/reisen/{$trip->public_id}/personen/{$max->public_id}/ernaehrung", ['diet' => ['gluten', 'pork'], 'diet_note' => 'Nussallergie'])
        ->assertRedirect();

    $raw = json_encode(DB::table('members')->find($max->id));
    expect($raw)->not->toContain('gluten')->not->toContain('Nuss');

    $this->actingAs(organizer($trip)->user)->get("/reisen/{$trip->public_id}/essen")
        ->assertSee('Kein Weizen/Gluten')->assertSee('Kein Schweinefleisch')->assertSee('Nussallergie');

    $this->actingAs($max->user)->put("/reisen/{$trip->public_id}/personen/{$max->public_id}/ernaehrung", ['diet' => ['zucker']])->assertSessionHasErrors('diet.0');
});

test('the diet form asks for one style and for single foods', function () {
    $trip = trip();
    $max = member($trip, 'Max');
    $path = "/reisen/{$trip->public_id}/personen/{$max->public_id}/ernaehrung";
    $this->actingAs($max->user);

    $this->get($path)->assertSee('Wie ernährst du dich?')->assertSee('Was davon isst oder verträgst du nicht?');
    $this->put($path, ['diet_style' => 'vegetarian', 'diet' => ['gluten']])->assertSessionHasNoErrors();
    expect($max->refresh()->diet)->toBe(['vegetarian', 'gluten']);
    $this->get($path)
        ->assertSeeHtml('name="diet_style" value="vegetarian" checked')
        ->assertSeeHtml('name="diet[]" value="gluten" checked')
        ->assertDontSeeHtml('name="diet[]" value="pork" checked');

    $this->put($path, ['diet_style' => 'gluten'])->assertSessionHasErrors('diet_style');
    $this->put($path, ['diet' => ['vegan']])->assertSessionHasErrors('diet.0');

    // Meat and fish without exceptions is nothing the cooks have to know
    $this->put($path, ['diet_style' => ''])->assertSessionHasNoErrors();
    expect($max->refresh()->diet)->toBeNull();
});

test('answers from the earlier single list stay valid', function (array $saved, array $shown) {
    $trip = trip();
    $max = member($trip, 'Max', ['diet' => $saved]);

    expect(array_column($max->dietOptions(), 'value'))->toBe($shown);
    $this->actingAs($max->user)->get("/reisen/{$trip->public_id}/personen/{$max->public_id}/ernaehrung")
        ->assertSeeHtml('name="diet_style" value="'.$shown[0].'" checked');
})->with([
    'only meat' => [['meat'], ['meat']],
    'no meat and no fish' => [['meat', 'fish'], ['vegetarian', 'fish']],
    'several styles' => [['gluten', 'vegetarian', 'vegan', 'meat'], ['vegan', 'gluten']],
]);

test('a removed person loses access and is deleted if the costs do not need them', function () {
    $trip = trip();
    $guest = User::factory()->guest()->create();
    $max = Member::factory()->for($trip)->for($guest)->create(['diet' => ['vegan']]);

    $this->actingAs(organizer($trip)->user)->delete("/reisen/{$trip->public_id}/personen/{$max->public_id}")->assertRedirect();

    expect(Member::find($max->id))->toBeNull()->and(User::find($guest->id))->toBeNull();
});

test('a removed person who paid something stays in the costs without diet details', function () {
    $trip = trip();
    $max = member($trip, 'Max', ['diet' => ['vegan'], 'diet_note' => 'Nussallergie']);
    $user = $max->user;
    $trip->expenses()->create(['title' => 'Pizza', 'amount_cents' => 6000, 'spent_on' => '2027-01-01', 'paid_by_member_id' => $max->id]);

    $this->actingAs(organizer($trip)->user)->delete("/reisen/{$trip->public_id}/personen/{$max->public_id}");
    $max->refresh();

    expect($max->removed_at)->not->toBeNull()->and($max->user_id)->toBeNull()->and($max->diet)->toBeNull()->and($max->diet_note)->toBeNull();
    $this->get("/reisen/{$trip->public_id}/kosten")->assertOk()->assertSee('Max (nicht mehr dabei)');
    $this->actingAs($user)->get("/reisen/{$trip->public_id}")->assertNotFound();
});

test('the organizer cannot be removed and cannot leave', function () {
    $trip = trip();
    $erika = organizer($trip);
    $this->actingAs($erika->user);

    $this->delete("/reisen/{$trip->public_id}/personen/{$erika->public_id}")->assertForbidden();
    $this->post("/reisen/{$trip->public_id}/verlassen")->assertSessionHas('error');
    expect($erika->refresh()->removed_at)->toBeNull();
});

test('leaving is possible once the costs are settled', function () {
    $trip = trip();
    $max = member($trip, 'Max');
    $expense = $trip->expenses()->create(['title' => 'Pizza', 'amount_cents' => 6000, 'spent_on' => '2027-01-01', 'paid_by_member_id' => organizer($trip)->id]);
    $this->actingAs($max->user);

    $this->post("/reisen/{$trip->public_id}/verlassen")->assertRedirect("/reisen/{$trip->public_id}/kosten");
    expect(Member::find($max->id))->not->toBeNull();

    $expense->delete();
    $this->post("/reisen/{$trip->public_id}/verlassen")->assertRedirect('/reisen');
    expect(Member::find($max->id))->toBeNull();
});

test('leaving the last trip without an e-mail address signs out', function () {
    $trip = trip();
    $guest = User::factory()->guest()->create();
    Member::factory()->for($trip)->for($guest)->create();

    $this->actingAs($guest)->post("/reisen/{$trip->public_id}/verlassen")->assertRedirect('/');

    $this->assertGuest();
    expect(User::find($guest->id))->toBeNull();
});
