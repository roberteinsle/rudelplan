<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationMode;
use App\Models\Trip;
use App\Services\InvitationService;
use App\Services\LoginCodeService;
use App\Services\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class InvitationController extends Controller
{
    public function __construct(
        private readonly InvitationService $invitations,
        private readonly Registration $registration,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        return $this->notNeeded($request) ?? view('invitation.request', [
            'operator' => $this->registration->operator(),
            'user' => $request->user(),
            'sent' => $request->session()->get('invitation_requested', false),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->notNeeded($request)) {
            return $redirect;
        }

        $request->merge(['email' => LoginCodeService::normalizeEmail($request->input('email'))]);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[\d\s+\-\/().]*\d[\d\s+\-\/().]*$/D'],
            'message' => ['required', 'string', 'max:1000'],
        ], ['phone.regex' => __('invitation.phone_invalid')]);

        // Only programs fill in the hidden field. They get the same answer as everyone else.
        if (! $request->filled('homepage')) {
            $this->invitations->request($data);
        }

        return to_route('invitation.request')->with('invitation_requested', true);
    }

    /** Only shows a button, for the same reason as show() */
    public function confirmation(string $token): View|Response
    {
        $invitation = $this->invitations->findUnconfirmed($token);

        return $invitation === null ? $this->invalid('confirm') : view('invitation.confirm', ['invitation' => $invitation, 'token' => $token]);
    }

    public function confirm(string $token): View|Response
    {
        return $this->invitations->confirm($token) ? view('invitation.confirmed') : $this->invalid('confirm');
    }

    /** Only shows a button: mail scanners open links in advance and would use them up */
    public function show(Request $request, string $token): View|Response
    {
        $invitation = $this->invitations->find($token);

        return $invitation === null ? $this->invalid() : view('invitation.accept', [
            'invitation' => $invitation,
            'token' => $token,
            'user' => $request->user(),
        ]);
    }

    public function redeem(Request $request, string $token): Response|RedirectResponse
    {
        $current = $request->user();
        $name = $current === null ? $request->validate(['name' => ['required', 'string', 'max:60']])['name'] : $current->name;
        $result = $this->invitations->redeem($token, $current, $name);

        if ($result === null) {
            return $this->invalid();
        }

        if ($current === null && ! $result['signIn']) {
            return to_route('login')->with('status', __('invitation.accepted_sign_in'));
        }

        if ($result['signIn']) {
            Auth::login($result['user'], remember: true);
            $request->session()->regenerate();
        }

        return to_route('trips.create')->with('status', __('invitation.accepted'));
    }

    private function notNeeded(Request $request): ?RedirectResponse
    {
        return match (true) {
            $request->user()?->can('create', Trip::class) === true => to_route('trips.create'),
            $this->registration->mode() === RegistrationMode::Open => to_route('register'),
            $this->registration->mode() === RegistrationMode::Closed => to_route($request->user() === null ? 'login' : 'trips.index')->with('error', __('invitation.closed')),
            default => null,
        };
    }

    private function invalid(string $link = 'accept'): Response
    {
        return response()->view('invitation.invalid', ['prefix' => $link === 'confirm' ? 'confirm_invalid' : 'invalid'], 404);
    }
}
