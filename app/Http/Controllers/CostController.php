<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Services\CostCalculator;
use Illuminate\Contracts\View\View;

class CostController extends Controller
{
    public function __invoke(Trip $trip, CostCalculator $calculator): View
    {
        return view('costs.index', [
            'overview' => $calculator->forTrip($trip),
            'people' => $trip->members()->get()->keyBy('id'),
            'expenses' => $trip->expenses()->with('payer')->latest('spent_on')->latest('id')->get(),
            'settlements' => $trip->settlements()->with(['from', 'to'])->latest('id')->get(),
        ]);
    }
}
