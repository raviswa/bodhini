<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * The page where staff answer guardians who asked to talk to a person.
 */
class WhatsappHandoffController extends Controller
{
    public function index(): View
    {
        $this->authorize('manage whatsapp handoffs');

        return view('pages.whatsapp-handoffs.index');
    }
}
