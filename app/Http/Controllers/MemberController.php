<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Services\CostCalculator;
use App\Services\MemberService;
use App\Support\Names;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function __construct(private readonly MemberService $members) {}

    public function index(Trip $trip): View
    {
        return view('members.index', [
            'groups' => $trip->groups(),
            'former' => $trip->members()->whereNotNull('removed_at')->get(),
        ]);
    }

    public function store(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeManage($trip);
        $adults = self::names($request, 'adults', required: true);
        $children = self::names($request, 'children');
        $this->members->addGroup($trip, $adults, $children, $this->me());

        return to_route('members.index', $trip)->with('status', __('members.added', ['names' => Names::join([...$adults, ...$children])]));
    }

    public function storeChildren(Request $request, Trip $trip): RedirectResponse
    {
        $children = self::names($request, 'children', required: true);
        $this->members->addChildren($trip, $this->me(), $children);

        return to_route('members.index', $trip)->with('status', __('members.added', ['names' => Names::join($children)]));
    }

    public function edit(Trip $trip, Member $member): View
    {
        $this->authorizeMember('update', $member);

        return view('members.edit', ['member' => $member]);
    }

    public function update(Request $request, Trip $trip, Member $member): RedirectResponse
    {
        $this->authorizeMember('update', $member);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'with' => ['nullable', 'integer', 'max:'.PHP_INT_MAX],
            'shares_costs' => ['sometimes', 'boolean'],
        ]);

        $changes = ['name' => $data['name']];
        if ($request->has('with')) {
            $changes['with'] = isset($data['with']) ? (int) $data['with'] : null;
        }
        if (isset($data['shares_costs'])) {
            $changes['shares_costs'] = (bool) $data['shares_costs'];
        }

        $this->members->update($trip, $member, $changes, $this->me());

        return to_route('members.index', $trip)->with('status', __('members.saved'));
    }

    public function destroy(Trip $trip, Member $member): RedirectResponse
    {
        $this->authorizeMember('remove', $member);
        $this->members->remove($member, $this->me());

        return to_route('members.index', $trip)->with('status', __('members.removed', ['name' => $member->name]));
    }

    public function releaseAccess(Trip $trip, Member $member): RedirectResponse
    {
        $this->authorizeMember('releaseAccess', $member);
        $this->members->releaseAccess($trip, $member, $this->me());

        return to_route('members.index', $trip)->with('status', __('members.released', ['name' => $member->name]));
    }

    public function leave(Request $request, Trip $trip, CostCalculator $costs): RedirectResponse
    {
        $me = $this->me();

        if ($me->is_organizer) {
            return to_route('trips.more', $trip)->with('error', __('members.organizer_cannot_leave'));
        }

        if ($costs->forTrip($trip)->balanceOf($me->id) !== 0) {
            return to_route('costs.index', $trip)->with('error', __('members.settle_first'));
        }

        $this->members->remove($me, null, 'left');

        // The account is gone if it had neither an e-mail address nor another trip
        if (! User::whereKey($request->user()?->id)->exists()) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();

            return to_route('start')->with('status', __('members.left', ['trip' => $trip->name]));
        }

        return to_route('trips.index')->with('status', __('members.left', ['trip' => $trip->name]));
    }

    /**
     * @return list<string>
     */
    private static function names(Request $request, string $field, bool $required = false): array
    {
        $request->validate([$field => [$required ? 'required' : 'nullable', 'string', 'max:500']]);
        $names = Names::split($request->string($field)->value());

        if ($required && $names === []) {
            throw ValidationException::withMessages([$field => __('validation.required', ['attribute' => __('validation.attributes.'.$field)])]);
        }

        foreach ($names as $name) {
            if (mb_strlen($name) > 60) {
                throw ValidationException::withMessages([$field => __('members.name_too_long')]);
            }
        }

        return $names;
    }
}
