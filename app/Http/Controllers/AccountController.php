<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountService;
use App\Services\AdminAccountService;
use App\Services\LoginCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly LoginCodeService $codes,
    ) {}

    public function show(Request $request, AdminAccountService $admins): View
    {
        return view('account.show', [
            'user' => $this->user($request),
            // Only a shortcut: the admin area has its own sign-in
            'isAdmin' => $admins->isAdminEmail((string) $this->user($request)->email),
            'organized' => $this->accounts->organizedTrips($this->user($request)),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->user($request)->update($request->validate(['name' => ['required', 'string', 'max:60']]));

        return to_route('account.show')->with('status', __('account.saved'));
    }

    public function sendEmailCode(Request $request): RedirectResponse
    {
        $request->merge(['email' => LoginCodeService::normalizeEmail($request->input('email'))]);
        $email = $request->validate(['email' => ['required', 'string', 'email', 'max:255']])['email'];

        $request->session()->put('account_email', $email);
        $this->codes->request($email, onlyExistingUsers: false);

        return to_route('account.email.code')->with('status', __('auth.code_sent'));
    }

    public function emailCode(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('account_email');

        return $email === null ? to_route('account.show') : view('auth.code', [
            'email' => $email,
            'isNew' => false,
            'action' => route('account.email.code'),
            'resend' => route('account.email'),
        ]);
    }

    public function redeemEmailCode(Request $request): RedirectResponse
    {
        $email = $request->session()->get('account_email');

        if ($email === null) {
            return to_route('account.show');
        }

        if (! $this->codes->redeem($email, AuthController::codeFrom($request))) {
            throw ValidationException::withMessages(['code' => __('auth.code_wrong')]);
        }

        $user = $this->user($request);
        $account = $this->accounts->attachEmail($user, $email);
        $request->session()->forget('account_email');

        if ($account->email !== $email) {
            return to_route('account.show')->with('error', __('account.email_in_use'));
        }

        if (! $account->is($user)) {
            Auth::login($account, remember: true);
        }
        $request->session()->regenerate();

        $trip = $request->session()->pull('joined_trip');

        return ($trip === null ? to_route('account.show') : to_route('trips.show', $trip))->with('status', __('account.email_saved'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        if ($this->accounts->organizedTrips($user)->isNotEmpty()) {
            return to_route('account.show')->with('error', __('account.delete_blocked'));
        }

        Auth::guard('web')->logoutCurrentDevice();
        $this->accounts->delete($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('start')->with('status', __('account.deleted'));
    }

    private function user(Request $request): User
    {
        return $request->user() ?? abort(401);
    }
}
