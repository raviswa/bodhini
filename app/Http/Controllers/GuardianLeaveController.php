<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * The page where staff answer leave notes guardians sent on WhatsApp.
 */
class GuardianLeaveController extends Controller
{
    public function index(): View
    {
        $this->authorize('manage guardian leave');

        return view('pages.guardian-leave.index');
    }
}
