<?php

namespace App\Http\Controllers;

use App\Enums\PortalArea;
use App\Models\StudentRecord;
use App\Services\Portal\PortalAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Show official documents in the family portal.
 */
class PortalDocumentsController extends Controller
{
    public function __construct(private PortalAccess $access) {}

    /**
     * Show the official documents page for one enrollment.
     */
    public function index(Request $request, StudentRecord $studentRecord): View
    {
        abort_unless($this->access->canRead($request->user(), $studentRecord), 403);
        abort_unless($this->access->areaIsOpen(PortalArea::Documents, $studentRecord->school_id), 404);

        return view('pages.portal.documents', [
            'studentRecord' => $studentRecord->load('user:id,name', 'school:id,name'),
        ]);
    }
}