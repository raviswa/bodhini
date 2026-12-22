<?php

namespace App\Http\Controllers;

use App\Models\StudentGuardianLeaveRequest;
use Illuminate\Contracts\View\View;

/**
 * The page where the class teacher or campus office answers absence requests.
 */
class GuardianLeaveController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', StudentGuardianLeaveRequest::class);

        return view('pages.guardian-leave.index');
    }
}
