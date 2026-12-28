<?php

namespace App\Http\Controllers;

use App\Enums\LegalKind;
use App\Services\LegalPages;
use Illuminate\Contracts\View\View;

class LegalController extends Controller
{
    public function __invoke(LegalKind $kind, LegalPages $pages): View
    {
        $page = $pages->find($kind) ?? abort(404);

        return view('legal.show', ['page' => $page, 'body' => $pages->html($page)]);
    }
}
