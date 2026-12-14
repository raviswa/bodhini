<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramAttendanceController extends Controller
{
    public function preschool(Request $request): View
    {
        abort_unless($request->user()?->can('read attendance'), 403);

        return view('pages.attendance.program-register', [
            'family' => 'core',
            'title' => 'Preschool attendance',
        ]);
    }

    public function programmes(Request $request): View
    {
        abort_unless($request->user()?->can('read attendance'), 403);

        return view('pages.attendance.program-register', [
            'family' => 'enrichment',
            'title' => 'Programmes attendance',
        ]);
    }
}
