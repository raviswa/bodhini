<?php

namespace App\Http\Controllers;

use App\Models\FeeReceiptPrintSetting;
use Illuminate\View\View;

class FeeReceiptPrintSettingsController extends Controller
{
    public function edit(): View
    {
        $this->authorize('viewAny', FeeReceiptPrintSetting::class);

        return view('pages.finance.fee-receipt-print-settings');
    }
}
