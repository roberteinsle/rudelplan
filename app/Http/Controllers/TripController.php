<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Modules\TripModuleRegistry;
use App\Services\ActivityLog;
use App\Services\Registration;
use App\Services\TripService;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TripController extends Controller
{
    public function __construct(private readonly TripService $trips) {}

    public function index(Request $request, Registration $registration): View
    {
        $trips = Trip::whereHas('activeMembers', fn ($query) => $query->where('user_id', $request->user()?->id))
            ->with('activeMembers')
            ->orderBy('starts_on')
            ->get();

        [$current, $past] = $trips->partition(fn (Trip $trip) => $trip->ends_on->toDateString() >= LocalDate::today());

        return view('trips.index', [
            'current' => $current,
            'past' => $past->reverse(),
            'mayCreate' => Gate::allows('create', Trip::class),
            'entry' => $registration->entry(),
        ]);
    }

    public function create(Registration $registration): View|RedirectResponse
    {
        if (Gate::denies('create', Trip::class)) {
            return $registration->entry() === null
                ? to_route('trips.index')->with('error', __('invitation.closed'))
                : to_route('invitation.request');
        }

        return view('trips.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Trip::class);
        $trip = $this->trips->create($request->user() ?? abort(401), $this->validated($request));

        return to_route('members.index', $trip)->with('status', __('trips.created'));
    }

    public function show(Trip $trip, TripModuleRegistry $modules, ActivityLog $log): View
    {
        $activities = $log->latest($trip, $this->me());

        return view('trips.show', [
            'cards' => array_filter(array_map(fn ($module) => $module->startCard($trip, $this->me()), $modules->all())),
            'activities' => $activities,
            'newIds' => $log->markSeen($activities, $this->me()),
        ]);
    }

    public function more(Trip $trip): View
    {
        return view('trips.more');
    }

    public function edit(Trip $trip): View
    {
        $this->authorizeManage($trip);

        return view('trips.edit');
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeManage($trip);
        $this->trips->update($trip, $this->validated($request), $this->me());

        return to_route('trips.show', $trip)->with('status', __('trips.saved'));
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        $this->authorizeManage($trip);
        $this->trips->delete($trip);

        return to_route('trips.index')->with('status', __('trips.deleted'));
    }

    /**
     * @return array{name: string, location: ?string, starts_on: string, ends_on: string}
     */
    private function validated(Request $request): array
    {
        // A single evening needs only one date
        $request->mergeIfMissing(['ends_on' => null]);
        if (! $request->filled('ends_on')) {
            $request->merge(['ends_on' => $request->input('starts_on')]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:120'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before:2100-01-01'],
        ]);

        if (CarbonImmutable::parse($data['starts_on'])->diffInDays($data['ends_on']) >= TripService::MAX_DAYS) {
            throw ValidationException::withMessages(['ends_on' => __('trips.too_long', ['max' => TripService::MAX_DAYS])]);
        }

        return [...$data, 'location' => $data['location'] ?? null];
    }
}
