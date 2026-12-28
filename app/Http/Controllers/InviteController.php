<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Services\InviteService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class InviteController extends Controller
{
    public function __construct(private readonly InviteService $invites) {}

    public function show(Request $request, string $token): Response|View|RedirectResponse
    {
        $trip = $this->invites->find($token);

        if ($trip === null) {
            return $this->invalid();
        }

        $user = $request->user();

        if ($user !== null && $trip->activeMembers->contains('user_id', $user->id)) {
            return to_route('trips.show', $trip);
        }

        if ($user === null) {
            // For people who already have an account and sign in from here
            $request->session()->put('url.intended', route('invite.show', $token));
        }

        return view('invite.show', [
            'trip' => $trip,
            'token' => $token,
            'free' => $trip->activeMembers->whereNull('user_id')->where('is_child', false),
        ]);
    }

    public function join(Request $request, string $token): Response|RedirectResponse
    {
        $trip = $this->invites->find($token);

        if ($trip === null) {
            return $this->invalid();
        }

        $data = $request->validate([
            'member' => ['required', 'string', 'regex:/^(neu|\d{1,18})$/D'],
            'name' => ['required_if:member,neu', 'nullable', 'string', 'max:60'],
            'with' => ['nullable', 'integer', 'max:'.PHP_INT_MAX],
        ], ['member.required' => __('invite.choose_name')]);

        $isNew = $data['member'] === 'neu';
        $member = $this->invites->join(
            $trip,
            $request->user(),
            $isNew ? null : (int) $data['member'],
            $isNew ? $data['name'] : null,
            $isNew && isset($data['with']) ? (int) $data['with'] : null,
        );

        if ($request->user() === null) {
            Auth::login($member->user()->firstOrFail(), remember: true);
        }
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $request->session()->put('joined_trip', $trip->id);

        return to_route('diet.edit', [$trip, $member]);
    }

    /** Last step after joining: the voluntary e-mail address */
    public function finish(Request $request, Trip $trip): View|RedirectResponse
    {
        if ($request->user()?->email !== null || $request->session()->get('joined_trip') !== $trip->id) {
            return to_route('trips.show', $trip);
        }

        return view('invite.finish');
    }

    public function renew(Trip $trip): RedirectResponse
    {
        $this->authorizeManage($trip);
        $this->invites->renew($trip, $this->me());

        return to_route('members.index', $trip)->with('status', __('invite.renewed'));
    }

    public function toggle(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeManage($trip);
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        $this->invites->setEnabled($trip, (bool) $enabled, $this->me());

        return to_route('members.index', $trip)->with('status', __($enabled ? 'invite.enabled' : 'invite.disabled'));
    }

    private function invalid(): Response
    {
        return response()->view('invite.invalid', status: 404);
    }
}
