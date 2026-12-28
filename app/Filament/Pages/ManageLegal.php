<?php

namespace App\Filament\Pages;

use App\Enums\LegalKind;
use App\Services\LegalPages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The operator's details, and the buttons that turn them into the legal notice and the privacy policy
 *
 * @property-read Schema $form
 */
class ManageLegal extends Page
{
    private const MARKDOWN_MAX = 20000;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $slug = 'rechtliches';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('legal.admin.nav');
    }

    /** Points out that a page no longer matches the details or the app */
    public static function getNavigationBadge(): ?string
    {
        return self::outdated() === [] ? null : '!';
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public function getTitle(): string
    {
        return __('legal.admin.title');
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof FilamentUser && $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function mount(LegalPages $pages): void
    {
        $this->form->fill([
            'log_retention_days' => 14,
            'cloudflare' => $pages->behindCloudflare(),
            ...array_filter($pages->details(), fn (mixed $value) => $value !== null),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Text::make(__('legal.admin.advice'))->color('warning'),
            Text::make(fn () => __('legal.admin.outdated', ['pages' => implode(', ', self::outdated())]))
                ->color('danger')
                ->visible(fn () => self::outdated() !== []),
            Section::make(__('legal.admin.operator_section'))->schema([
                Grid::make(['default' => 1, 'md' => 2])->schema([
                    $this->text('operator', 200)->required(),
                    $this->text('representative', 200),
                    $this->text('street', 200)->required(),
                    $this->text('postcode_city', 200)->required(),
                    $this->text('country', 100),
                    $this->text('email', 200)->email()->required(),
                    $this->text('phone', 50)->tel(),
                    $this->text('vat_id', 50),
                    $this->text('business_id', 50),
                    $this->text('register_court', 200),
                    $this->text('register_number', 100),
                ]),
                $this->area('responsible', 1000),
                $this->area('supervisory', 1000),
                $this->area('profession', 2000),
                Toggle::make('dispute_participation')->label(__('legal.fields.dispute_participation.label'))->live(),
                $this->area('dispute_body', 1000)->required()->visible(fn (Get $get) => (bool) $get('dispute_participation')),
            ]),
            Section::make(__('legal.admin.privacy_section'))->schema([
                $this->area('hoster', 1000),
                Toggle::make('cloudflare')->label(__('legal.fields.cloudflare.label'))->helperText(__('legal.fields.cloudflare.hint')),
                $this->area('mail_provider', 1000),
                TextInput::make('log_retention_days')->label(__('legal.fields.log_retention_days.label'))->helperText(__('legal.fields.log_retention_days.hint'))
                    ->integer()->minValue(1)->maxValue(365)->required(),
                $this->area('dpo', 1000),
            ]),
            Section::make(__('legal.admin.own_section'))->description(__('legal.admin.own_text'))->collapsed()->schema([
                $this->markdown('imprint_intro'),
                $this->markdown('imprint_extra'),
                $this->markdown('privacy_intro'),
                $this->markdown('privacy_extra'),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('app.save'))->submit('save'),
                        $this->generateImprintAction(),
                        $this->generatePrivacyAction(),
                    ]),
                ]),
        ]);
    }

    public function save(LegalPages $pages): void
    {
        $pages->save($this->form->getState());

        Notification::make()->title(__('legal.admin.saved'))->success()->send();
    }

    public function generateImprintAction(): Action
    {
        return $this->generateAction('generateImprint', LegalKind::Imprint);
    }

    public function generatePrivacyAction(): Action
    {
        return $this->generateAction('generatePrivacy', LegalKind::Privacy);
    }

    private function generateAction(string $name, LegalKind $kind): Action
    {
        $exists = app(LegalPages::class)->find($kind) !== null;

        return Action::make($name)
            ->label(__($exists ? 'legal.admin.regenerate' : 'legal.admin.generate', ['page' => $kind->title()]))
            ->color('gray')
            ->icon(Heroicon::OutlinedDocumentPlus)
            ->action(function (LegalPages $pages) use ($kind) {
                // Saves first, so that the page always uses what is on the screen
                $pages->save($this->form->getState());
                $pages->generate($kind);

                Notification::make()
                    ->title(__('legal.admin.generated', ['page' => $kind->title()]))
                    ->actions([Action::make('open')->label(__('legal.admin.open'))->url(route('legal', $kind), shouldOpenInNewTab: true)])
                    ->success()
                    ->send();
            });
    }

    private function text(string $name, int $max): TextInput
    {
        return TextInput::make($name)->label(__("legal.fields.$name.label"))->helperText($this->hint($name))->maxLength($max);
    }

    private function area(string $name, int $max): Textarea
    {
        return Textarea::make($name)->label(__("legal.fields.$name.label"))->helperText($this->hint($name))->rows(3)->maxLength($max);
    }

    private function markdown(string $name): MarkdownEditor
    {
        return MarkdownEditor::make($name)->label(__("legal.fields.$name.label"))
            ->toolbarButtons([['heading', 'bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']])
            ->maxLength(self::MARKDOWN_MAX);
    }

    private function hint(string $name): ?string
    {
        return trans()->has("legal.fields.$name.hint") ? __("legal.fields.$name.hint") : null;
    }

    /** @return list<string> */
    private static function outdated(): array
    {
        $pages = app(LegalPages::class);

        return array_values(array_map(
            fn (LegalKind $kind) => $kind->title(),
            array_filter(LegalKind::cases(), fn (LegalKind $kind) => $pages->outdated($kind)),
        ));
    }
}
