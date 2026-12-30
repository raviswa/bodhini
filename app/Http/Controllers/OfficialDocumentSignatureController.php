<?php

namespace App\Http\Controllers;

use App\Actions\Documents\ManageOfficialDocumentSignatures;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The page where a school keeps its signatures and seal.
 */
class OfficialDocumentSignatureController extends Controller
{
    public function edit(Request $request, ManageOfficialDocumentSignatures $signatures): View
    {
        abort_unless($signatures->mayManage($request->user()), 403);

        return view('pages.documents.signatures');
    }
}
