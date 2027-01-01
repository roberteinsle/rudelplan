<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationMode;
use App\Models\Trip;
use App\Services\AccountService;
use App\Services\LoginCodeService;
use App\Services\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly LoginCodeService $codes,
        private readonly AccountService $accounts,
        private readonly Registration $registration,
    ) {}

    public function register(): View|RedirectResponse
    {
        return $this->notOpen() ?? view('auth.register');
    }

    public function sendRegister(Request $request): RedirectResponse
    {
        if ($redirect = $this->notOpen()) {
            return $redirect;
        }

        $data = $this->validateEmail($request, ['name' => ['required', 'string', 'max:60']]);

        return $this->send($request, $data['email'], $data['name']);
    }

    public function login(): View
    {
        return view('auth.login', ['entry' => $this->registration->entry()]);
    }

    public function sendLogin(Request $request): RedirectResponse
    {
        return $this->send($request, $this->validateEmail($request)['email'], null);
    }

    public function code(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('login.email');

        return $email === null ? to_route('login') : view('auth.code', [
            'email' => $email,
            'isNew' => $request->session()->has('login.name'),
            'action' => route('login.code'),
            'resend' => route('login.resend'),
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('login.email');

        return $email === null ? to_route('login') : $this->send($request, $email, $request->session()->get('login.name'));
    }

    public function redeem(Request $request): RedirectResponse
    {
        $email = $request->session()->get('login.email');

        if ($email === null) {
            return to_route('login');
        }

        $code = self::codeFrom($request);
        $user = $this->codes->redeem($email, $code)
            ? $this->accounts->findOrCreate($email, $request->session()->get('login.name'))
            : null;

        if ($user === null) {
            throw ValidationException::withMessages(['code' => __('auth.code_wrong')]);
        }

        $request->session()->forget('login');
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        // Only addresses of this app end up in "intended", it is never read from the request
        return redirect()->intended(route($user->members()->exists() || $user->cannot('create', Trip::class) ? 'trips.index' : 'trips.create'))->with('registered', $user->wasRecentlyCreated);
    }

    public function logout(Request $request): RedirectResponse
    {
        // Other devices stay signed in
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('start');
    }

    /** Spaces and dashes are fine */
    public static function codeFrom(Request $request): string
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);

        return preg_replace('/[\s\-]/', '', $request->string('code')->value()) ?? '';
    }

    /** Where to go instead of registering, null while everyone may register */
    private function notOpen(): ?RedirectResponse
    {
        return match ($this->registration->mode()) {
            RegistrationMode::Open => null,
            RegistrationMode::Invite => to_route('invitation.request'),
            RegistrationMode::Closed => to_route('login')->with('error', __('invitation.closed')),
        };
    }

    private function send(Request $request, string $email, ?string $name): RedirectResponse
    {
        $request->session()->put('login', array_filter(['email' => $email, 'name' => $name]));
        $this->codes->request($email, onlyExistingUsers: $name === null);

        return to_route('login.code')->with('status', __('auth.code_sent'));
    }

    /**
     * @param  array<string, list<string>>  $rules
     * @return array<string, string>
     */
    private function validateEmail(Request $request, array $rules = []): array
    {
        $request->merge(['email' => LoginCodeService::normalizeEmail($request->input('email'))]);

        return $request->validate([...$rules, 'email' => ['required', 'string', 'email', 'max:255']]);
    }
}
