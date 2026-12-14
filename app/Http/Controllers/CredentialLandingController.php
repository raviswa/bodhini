<?php

namespace App\Http\Controllers;

use App\Actions\IdCard\ResolveIdCredential;
use App\Enums\IdCredentialSubjectType;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Public page opened when a printed card QR is scanned in a normal camera app.
 *
 * Attendance marking uses the scanner API; this page only confirms the card.
 */
class CredentialLandingController extends Controller
{
    public function show(string $token, ResolveIdCredential $resolve): View|Response
    {
        $credential = $resolve->resolve($token);

        if ($credential === null) {
            return response()
                ->view('pages.credentials.invalid', [], 404);
        }

        $name = match ($credential->subject_type) {
            IdCredentialSubjectType::StudentRecord => StudentRecord::query()
                ->with('user')
                ->find($credential->subject_id)
                ?->user
                ?->name,
            IdCredentialSubjectType::StaffProfile => StaffProfile::query()
                ->with('user')
                ->find($credential->subject_id)
                ?->user
                ?->name,
        };

        return view('pages.credentials.show', [
            'credential' => $credential,
            'personName' => $name ?? 'Card holder',
            'schoolName' => $credential->school?->name ?? 'Campus',
        ]);
    }
}
