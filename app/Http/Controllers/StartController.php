<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StartController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        return $request->user() === null ? view('start') : to_route('trips.index');
    }
}
