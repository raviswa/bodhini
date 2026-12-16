<?php

namespace App\Http\Controllers;

use App\Actions\ParentApi\PatchChildContactDetails;
use App\Actions\Portal\SubmitChildCorrectionRequest;
use App\Exceptions\InvalidValueException;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ParentChildEditLinkController extends Controller
{
    public function store(
        Request $request,
        string $studentRecord,
        GuardianChildAccess $access,
        SubmitChildCorrectionRequest $submitCorrection,
        PatchChildContactDetails $patchDetails,
    ): SymfonyResponse {
        abort_unless($request->hasValidSignature(), 403);

        $guardian = User::query()->findOrFail((int) $request->input('guardian'));
        $enrollment = StudentRecord::query()->where('public_id', $studentRecord)->firstOrFail();

        abort_unless($access->guardianCanViewEnrollment($guardian, $enrollment), 403);

        $mode = (string) $request->input('mode', 'correction');

        try {
            if ($mode === 'direct') {
                $validated = $request->validate([
                    'address' => ['nullable', 'string', 'max:255'],
                    'address_line_2' => ['nullable', 'string', 'max:255'],
                    'city' => ['nullable', 'string', 'max:100'],
                    'state' => ['nullable', 'string', 'max:100'],
                    'postal_code' => ['nullable', 'string', 'max:30'],
                    'country' => ['nullable', 'string', 'max:100'],
                    'alternate_phone' => ['nullable', 'string', 'max:30'],
                    'emergency_contact_name' => ['nullable', 'string', 'max:150'],
                    'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
                    'emergency_contact_relationship' => ['nullable', 'string', 'max:50'],
                ]);

                $attributes = array_filter(
                    $validated,
                    static fn ($value): bool => $value !== null && $value !== '',
                );

                $patchDetails->patch($guardian, $enrollment, $attributes);

                return response()->view('parent.link-done', [
                    'title' => 'Details saved',
                    'message' => 'Contact details were updated.',
                ]);
            }

            $validated = $request->validate([
                'proposed.name' => ['nullable', 'string', 'max:255'],
                'proposed.birthday' => ['nullable', 'date'],
                'proposed.address' => ['nullable', 'string', 'max:255'],
                'proposed.address_line_2' => ['nullable', 'string', 'max:255'],
                'proposed.city' => ['nullable', 'string', 'max:100'],
                'proposed.state' => ['nullable', 'string', 'max:100'],
                'proposed.postal_code' => ['nullable', 'string', 'max:30'],
                'proposed.country' => ['nullable', 'string', 'max:100'],
                'proposed.alternate_phone' => ['nullable', 'string', 'max:30'],
                'proposed.emergency_contact_name' => ['nullable', 'string', 'max:150'],
                'proposed.emergency_contact_phone' => ['nullable', 'string', 'max:30'],
                'proposed.emergency_contact_relationship' => ['nullable', 'string', 'max:50'],
                'message' => ['nullable', 'string', 'max:2000'],
            ]);

            /** @var array<string, mixed> $proposed */
            $proposed = array_filter(
                $validated['proposed'] ?? [],
                static fn ($value): bool => $value !== null && $value !== '',
            );

            $submitCorrection->submit(
                $guardian,
                $enrollment,
                $proposed,
                $validated['message'] ?? null,
            );

            return response()->view('parent.link-done', [
                'title' => 'Correction sent',
                'message' => 'The school will review your correction request.',
            ]);
        } catch (InvalidValueException $exception) {
            return back()->withErrors(['form' => $exception->getMessage()])->withInput();
        }
    }
}
