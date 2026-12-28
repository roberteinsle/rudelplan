<?php

namespace App\Http\Controllers;

use App\Services\AdminAccountService;
use App\Services\LoginCodeService;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminLinkController extends Controller
{
    public function __construct(private readonly AdminAccountService $accounts) {}

    public function send(Request $request): RedirectResponse
    {
        $request->merge(['email' => LoginCodeService::normalizeEmail($request->input('email'))]);
        $this->accounts->requestLink($request->validate(['email' => ['required', 'string', 'email', 'max:255']])['email']);

        return redirect($this->loginUrl())->with('admin_link_sent', true);
    }

    /** Only shows a button: mail scanners open links in advance and would use them up */
    public function show(string $token): View
    {
        return view('admin.link', ['token' => $token]);
    }

    public function redeem(Request $request, string $token): RedirectResponse
    {
        $admin = $this->accounts->redeemLink($token);

        if ($admin === null) {
            return redirect($this->loginUrl())->with('admin_link_invalid', true);
        }

        $this->accounts->signIn($admin, $request->session(), 'link');

        return redirect((string) Filament::getPanel('admin')->getUrl());
    }

    private function loginUrl(): string
    {
        return (string) Filament::getPanel('admin')->getLoginUrl();
    }
}
