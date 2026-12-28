<?php

namespace App\Console\Commands;

use App\Services\AdminAccountService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The way in while e-mails do not work yet. Whoever can run commands on the server owns the data anyway.
 */
#[Signature('admin:link')]
#[Description('Print a one-time sign-in link for the admin area')]
class AdminLinkCommand extends Command
{
    public function handle(AdminAccountService $accounts): int
    {
        if (! $accounts->isAdminEmail((string) config('app.admin_email'))) {
            $this->error(__('admin.command.no_email'));

            return self::FAILURE;
        }

        $this->line(__('admin.command.link', ['minutes' => AdminAccountService::MINUTES]));
        $this->line($accounts->createLink());

        return self::SUCCESS;
    }
}
