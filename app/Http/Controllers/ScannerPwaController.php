<?php

namespace App\Http\Controllers;

use App\Enums\Feature;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScannerPwaController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless(features()->enabled(Feature::Attendance), 404);
        abort_unless($request->user()?->can('scan attendance'), 403);

        return view('scanner.pwa', [
            'campusName' => current_school()->name,
        ]);
    }
}