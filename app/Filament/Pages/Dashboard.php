<?php

namespace App\Filament\Pages;

use App\Mail\TestMail;
use App\Models\Admin;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class Dashboard extends BaseDashboard
{
    public static function getNavigationLabel(): string
    {
        return __('admin.overview.title');
    }

    public function getTitle(): string
    {
        return __('admin.overview.title');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('testMail')
                ->label(__('admin.test_mail.action'))
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->rateLimit(5)
                ->action(fn () => $this->sendTestMail()),
        ];
    }

    private function sendTestMail(): void
    {
        $admin = Filament::auth()->user();
        abort_unless($admin instanceof Admin, 403);

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            Notification::make()->warning()->title(__('admin.test_mail.not_configured'))->body(__('admin.test_mail.not_configured_text'))->persistent()->send();

            return;
        }

        try {
            Mail::to($admin->email)->send(new TestMail);
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->danger()->title(__('admin.test_mail.failed'))
                ->body(e(Str::limit($exception->getMessage(), 300)))->persistent()->send();

            return;
        }

        Notification::make()->success()->title(__('admin.test_mail.sent'))->body(__('admin.test_mail.sent_text', ['email' => $admin->email]))->send();
    }
}
