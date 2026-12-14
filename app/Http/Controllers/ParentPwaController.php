<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ParentPwaController extends Controller
{
    public function __invoke(): View
    {
        return view('parent.pwa');
    }
}
