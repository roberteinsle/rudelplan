<?php

namespace App\Services;

use App\Enums\LegalKind;
use App\Enums\RegistrationMode;
use App\Models\LegalPage;
use App\Models\Setting;
use App\Support\LegalDetails;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Legal notice and privacy policy: the operator enters the details in the admin area, the pages are
 * generated from the templates in resources/views/legal. The templates describe what the app really does,
 * so they change together with it. They are a starting point and no legal advice.
 */
class LegalPages
{
    private const SETTING = 'legal';

    public function __construct(private readonly Registration $registration) {}

    /** @return array<string, mixed> */
    public function details(): array
    {
        return Setting::find(self::SETTING)->value ?? [];
    }

    /** @param  array<string, mixed>  $details  validated */
    public function save(array $details): void
    {
        Setting::updateOrCreate(['key' => self::SETTING], ['value' => $details]);
    }

    /** Creates or replaces the page and publishes it */
    public function generate(LegalKind $kind): LegalPage
    {
        return DB::transaction(function () use ($kind) {
            $page = LegalPage::find($kind->value) ?? new LegalPage(['kind' => $kind]);
            $page->fill([
                'body' => $this->markdown($kind, now()->timezone(config('app.display_timezone'))->translatedFormat(__('app.date.full'))),
                'fingerprint' => $this->fingerprint($kind),
            ]);
            // Also when the text stays the same: the date is what visitors and search engines see
            $page->updated_at = now()->toImmutable();
            $page->save();

            return $page;
        });
    }

    public function find(LegalKind $kind): ?LegalPage
    {
        return LegalPage::find($kind->value);
    }

    /**
     * Published pages, legal notice first. The start page must also open while the database is unreachable.
     *
     * @return Collection<int, LegalPage>
     */
    public function published(): Collection
    {
        return rescue(fn () => LegalPage::query()->orderByDesc('kind')->get()->toBase(), collect());
    }

    /** Whether the details or the template have changed since the page was generated */
    public function outdated(LegalKind $kind): bool
    {
        $page = $this->find($kind);

        return $page !== null && $page->fingerprint !== $this->fingerprint($kind);
    }

    public function html(LegalPage $page): HtmlString
    {
        return new HtmlString(Str::markdown($page->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]));
    }

    /** Cloudflare adds this header to every request it passes on */
    public function behindCloudflare(): bool
    {
        return request()->hasHeader('CF-Ray');
    }

    private function markdown(LegalKind $kind, string $date): string
    {
        $text = view($kind === LegalKind::Imprint ? 'legal.imprint' : 'legal.privacy', [
            'd' => new LegalDetails($this->details()),
            'date' => $date,
            'codeMinutes' => LoginCodeService::MINUTES,
            'byInvitation' => $this->registration->mode() === RegistrationMode::Invite,
            'keepDays' => InvitationService::KEEP_DAYS,
            'confirmDays' => InvitationService::DAYS,
            'sessionMinutes' => (int) config('session.lifetime'),
        ])->render();

        // Livewire marks every condition with comments while it renders the admin page. They would change the fingerprint.
        return trim(str_replace(['<!--[if BLOCK]><![endif]-->', '<!--[if ENDBLOCK]><![endif]-->'], '', $text))."\n";
    }

    private function fingerprint(LegalKind $kind): string
    {
        return hash('sha256', $this->markdown($kind, ''));
    }
}
