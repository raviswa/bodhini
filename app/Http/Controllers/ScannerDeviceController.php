<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ScannerDeviceController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(
            $request->user()?->can('scan attendance')
                || $request->user()?->can('manage attendance settings'),
            403,
        );

        return view('pages.scanner-devices.index');
    }
}
