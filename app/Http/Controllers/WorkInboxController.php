<?php

namespace App\Http\Controllers;

use App\Services\Inbox\WorkInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The one page that gathers every request waiting for the signed-in person.
 */
class WorkInboxController extends Controller
{
    public function index(Request $request, WorkInbox $inbox): View
    {
        abort_unless($inbox->mayOpen($request->user()), 403);

        return view('pages.inbox.index');
    }
}
