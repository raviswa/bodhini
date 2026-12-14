<?php

namespace App\Http\Controllers;

use App\Models\AdmissionEnquiry;
use Illuminate\Contracts\View\View;

class AdmissionEnquiryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AdmissionEnquiry::class);

        return view('pages.admissions.enquiries');
    }
}
