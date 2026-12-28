<?php

use App\Enums\LegalKind;
use App\Filament\Pages\ManageLegal;
use App\Models\Admin;
use App\Models\User;
use App\Services\LegalPages;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(fn () => config(['app.url' => 'https://rudelplan.example.com', 'app.search_indexing' => true, 'app.admin_email' => 'admin@example.com']));

/** @return array<string, mixed> */
function legalDetails(array $details = []): array
{
    return [
        'operator' => 'Erika Mustermann', 'street' => 'Musterweg 1', 'postcode_city' => '12345 Musterstadt',
        'email' => 'erika@example.com', 'phone' => '030 / 123 45-6', 'log_retention_days' => 14, ...$details,
    ];
}

function generateLegal(array $details = []): void
{
    $pages = app(LegalPages::class);
    $pages->save(legalDetails($details));
    array_map($pages->generate(...), LegalKind::cases());
}

function signInAsAdmin(): void
{
    test()->actingAs(Admin::factory()->create(), 'admin');
    Filament::setCurrentPanel('admin');
}

test('without generated pages there is nothing to open or link', function () {
    $this->get('/impressum')->assertNotFound();
    $this->get('/datenschutz')->assertNotFound();
    $this->get('/')->assertOk()->assertDontSee('/impressum"', false);
});

test('generated pages are public, linked everywhere and listed', function () {
    generateLegal();

    $this->get('/impressum')->assertOk()->assertDontSee('noindex')
        ->assertSee('Erika Mustermann<br />', false)
        ->assertSee('href="mailto:erika@example.com"', false)
        ->assertSee('href="tel:+4930123456"', false)
        ->assertSee('<link rel="canonical" href="https://rudelplan.example.com/impressum">', false);
    $this->get('/datenschutz')->assertOk()->assertSee('14 Tagen')->assertSee('Ernährung')->assertDontSee('Cloudflare');

    foreach (['/', '/anmelden', '/impressum'] as $path) {
        $this->get($path)->assertSee('href="https://rudelplan.example.com/impressum"', false)->assertSee('href="https://rudelplan.example.com/datenschutz"', false);
    }

    $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
    expect(array_map(fn ($url) => (string) $url->loc, iterator_to_array($xml->url, false)))->toBe([
        'https://rudelplan.example.com/', 'https://rudelplan.example.com/impressum', 'https://rudelplan.example.com/datenschutz',
    ])->and((string) $xml->url[1]->lastmod)->not->toBeEmpty();
});

test('no template leaves Markdown or empty parts behind', function (array $details) {
    generateLegal($details);

    foreach (['/impressum', '/datenschutz'] as $path) {
        preg_match('~<div class="card prose">(.*?)</div>~s', $this->get($path)->assertOk()->getContent(), $match);
        $text = html_entity_decode(strip_tags($match[1]));

        expect($text)->not->toMatch('~\*\*|##|\\\\|\]\(|@if|@endif|\{\{~')
            ->and($match[1])->not->toMatch('~<(p|h2|li)>\s*</~');
    }
})->with([
    'required only' => [['phone' => null]],
    'everything' => [[
        'representative' => 'Max Mustermann', 'country' => 'Deutschland', 'vat_id' => 'DE123456789', 'business_id' => 'DE123456789-00001',
        'register_court' => 'Amtsgericht Musterstadt', 'register_number' => 'HRB 12345', 'responsible' => "Max Mustermann\nMusterweg 2",
        'supervisory' => 'Amt', 'profession' => 'Kammer', 'dispute_participation' => true, 'dispute_body' => 'Stelle', 'hoster' => "Muster GmbH\nWeg 1",
        'cloudflare' => true, 'mail_provider' => 'Mail GmbH', 'dpo' => 'Lena', 'imprint_intro' => 'Hallo', 'imprint_extra' => '## Bilder',
        'privacy_intro' => 'Hallo', 'privacy_extra' => '- Punkt',
    ]],
]);

test('entries cannot inject HTML or formatting', function () {
    generateLegal(['operator' => '*Erika* <script>alert(1)</script>', 'imprint_extra' => "<script>alert(2)</script>\n\n[Link](javascript:alert(3))"]);

    $this->get('/impressum')->assertOk()->assertSee('*Erika*')
        ->assertDontSee('<script>alert', false)->assertDontSee('href="javascript', false);
});

test('saving changes the page only after generating again', function () {
    generateLegal();
    $pages = app(LegalPages::class);
    expect($pages->outdated(LegalKind::Imprint))->toBeFalse();

    $pages->save(legalDetails(['street' => 'Neuer Weg 2']));
    expect($pages->outdated(LegalKind::Imprint))->toBeTrue();
    $this->get('/impressum')->assertSee('Musterweg 1')->assertDontSee('Neuer Weg');

    $pages->generate(LegalKind::Imprint);
    expect($pages->outdated(LegalKind::Imprint))->toBeFalse();
    $this->get('/impressum')->assertSee('Neuer Weg 2');
});

test('the operator\'s own addresses are used until a page is generated', function () {
    config(['app.legal_notice_url' => 'https://example.com/impressum']);
    $this->get('/')->assertSee('href="https://example.com/impressum"', false);

    generateLegal();
    $this->get('/')->assertDontSee('href="https://example.com/impressum"', false);
});

test('with indexing switched off the pages stay readable but unlisted', function () {
    generateLegal();
    config(['app.search_indexing' => false]);

    $this->get('/impressum')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
});

test('the admin enters the details and generates both pages', function () {
    signInAsAdmin();

    Livewire::test(ManageLegal::class)
        ->fillForm(legalDetails())
        ->callAction('generateImprint')->assertHasNoFormErrors()
        ->callAction('generatePrivacy')->assertHasNoFormErrors();

    $this->get('/impressum')->assertOk()->assertSee('Erika Mustermann');
    $this->get('/datenschutz')->assertOk();
    // Rendered inside Livewire, the templates must give the same text
    $this->get(ManageLegal::getUrl())->assertOk()->assertDontSee('legal.')->assertDontSee('Bitte neu erzeugen');

    app(LegalPages::class)->save(legalDetails(['street' => 'Neuer Weg 2']));
    $this->get(ManageLegal::getUrl())->assertSee('Bitte neu erzeugen: Impressum, Datenschutzerklärung.');
});

test('missing or wrong details are refused', function (array $details, string $field) {
    signInAsAdmin();

    Livewire::test(ManageLegal::class)->fillForm(legalDetails($details))->call('save')->assertHasFormErrors([$field]);
    Livewire::test(ManageLegal::class)->fillForm(legalDetails($details))->callAction('generateImprint');
    $this->get('/impressum')->assertNotFound();
})->with([
    'no operator' => [['operator' => ''], 'operator'],
    'wrong e-mail' => [['email' => 'erika'], 'email'],
    'too long' => [['street' => str_repeat('a', 201)], 'street'],
    'no days' => [['log_retention_days' => 0], 'log_retention_days'],
]);

test('only the admin can open the form', function () {
    $this->get(ManageLegal::getUrl(panel: 'admin'))->assertRedirect();

    $this->actingAs(User::factory()->create(['email' => 'erika@example.com']))
        ->get(ManageLegal::getUrl(panel: 'admin'))->assertRedirect('/verwaltung/anmelden');
});
