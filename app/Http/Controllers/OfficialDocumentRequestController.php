<?php

namespace App\Http\Controllers;

use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Models\OfficialDocumentRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Pages for asking for certificates and letters and for answering those requests.
 */
class OfficialDocumentRequestController extends Controller
{
    public function __construct(private ManageOfficialDocumentRequest $requests) {}

    public function mine(Request $request): View
    {
        abort_unless($this->requests->mayRequestAsStaff($request->user()), 403);

        return view('pages.documents.mine');
    }

    public function index(Request $request): View
    {
        abort_unless($this->requests->mayHandleAny($request->user()), 403);

        return view('pages.documents.requests');
    }

    public function show(Request $request, OfficialDocumentRequest $documentRequest): View
    {
        $actor = $request->user();
        abort_unless($this->requests->mayDecline($documentRequest, $actor), 403);
        $documentRequest->load(['subject', 'requestedBy']);

        return view('pages.documents.request', [
            'documentRequest' => $documentRequest,
            'mayIssue' => $documentRequest->isPending() && $this->requests->mayIssue($documentRequest, $actor),
        ]);
    }
}
