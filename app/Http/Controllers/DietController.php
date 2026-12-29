<?php

namespace App\Http\Controllers;

use App\Enums\DietOption;
use App\Models\Member;
use App\Models\Trip;
use App\Services\MemberService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DietController extends Controller
{
    public function edit(Request $request, Trip $trip, Member $member): View
    {
        $this->authorizeMember('updateDiet', $member);

        return view('members.diet', [
            'member' => $member,
            'joining' => $this->isJoining($request, $trip, $member),
        ]);
    }

    public function update(Request $request, Trip $trip, Member $member, MemberService $members): RedirectResponse
    {
        $this->authorizeMember('updateDiet', $member);
        $data = $request->validate([
            'diet_style' => ['nullable', 'string', Rule::enum(DietOption::class)->only(DietOption::styles())],
            'diet' => ['array', 'max:'.count(DietOption::exclusions())],
            'diet.*' => ['string', 'distinct', Rule::enum(DietOption::class)->only(DietOption::exclusions())],
            'diet_note' => ['nullable', 'string', 'max:200'],
        ]);

        $options = array_values(array_filter([$data['diet_style'] ?? null, ...($data['diet'] ?? [])]));

        $members->updateDiet($trip, $member, $options, $data['diet_note'] ?? null, $this->me());

        if ($this->isJoining($request, $trip, $member)) {
            return to_route('invite.finish', $trip);
        }

        return to_route('meals.index', $trip)->with('status', __('diet.saved'));
    }

    private function isJoining(Request $request, Trip $trip, Member $member): bool
    {
        return $member->is($this->me()) && $request->session()->get('joined_trip') === $trip->id;
    }
}
