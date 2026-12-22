<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\IdCard\IssueIdCredential;
use App\Enums\AuditAction;
use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Models\IdCardTemplate;
use App\Models\IdCredential;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Services\IdCard\IdCardDesignCatalog;
use App\Services\IdCard\IdCardLearnerFinder;
use App\Services\IdCard\IdCardPdfPrinter;
use App\Services\IdCard\MissingIdCardPhotoFinder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class IdCardController extends Controller
{
    public function index(
        Request $request,
        IdCardDesignCatalog $designs,
        MissingIdCardPhotoFinder $missingPhotos,
        IdCardLearnerFinder $learners,
    ): View {
        $this->authorize('viewAny', IdCardTemplate::class);

        $school = current_school();
        $template = IdCardTemplate::query()
            ->where('school_id', $school->id)
            ->where('is_default', true)
            ->first();

        $credentials = IdCredential::query()
            ->where('school_id', $school->id)
            ->where('status', IdCredentialStatus::Active)
            ->orderByDesc('issued_at')
            ->limit(100)
            ->get();

        $search = trim((string) $request->query('q', ''));
        $photos = (string) $request->query('photos', 'with');

        return view('pages.id-cards.index', [
            'template' => $template,
            'designs' => $designs->all(),
            'credentials' => $learners->namedCredentials($credentials),
            'missingPhotos' => $missingPhotos->forSchool($school->id),
            'learners' => $learners->forSchool($school->id, $search, $photos),
            'search' => $search,
            'photos' => in_array($photos, ['with', 'missing', 'all'], true) ? $photos : 'with',
        ]);
    }

    public function print(Request $request, IdCardPdfPrinter $printer, RecordAuditEvent $audit): Response
    {
        $this->authorize('viewAny', IdCardTemplate::class);

        $school = current_school();
        $validated = $request->validate([
            'credential_ids' => ['required', 'array', 'min:1'],
            'credential_ids.*' => ['integer'],
            'token' => ['nullable', 'string'],
        ]);

        $template = IdCardTemplate::query()
            ->where('school_id', $school->id)
            ->where('is_default', true)
            ->first();

        if ($template === null) {
            throw ValidationException::withMessages([
                'credential_ids' => 'Save an ID card template before printing.',
            ]);
        }

        $credentials = IdCredential::query()
            ->where('school_id', $school->id)
            ->whereIn('id', $validated['credential_ids'])
            ->get();

        if ($credentials->isEmpty()) {
            throw ValidationException::withMessages([
                'credential_ids' => 'No matching cards were found on this campus.',
            ]);
        }

        foreach ($credentials as $credential) {
            $this->authorize('print', $credential);
        }

        $token = $validated['token'] ?? null;
        $items = $credentials->map(function (IdCredential $credential) use ($token, $credentials): array {
            $item = ['credential' => $credential];
            $printable = is_string($token) && $token !== '' && $credentials->count() === 1
                ? $token
                : $credential->printableToken();

            if (is_string($printable) && $printable !== '') {
                $item['token'] = $printable;
            }

            return $item;
        })->all();

        $audit->record(
            AuditAction::IdCardsPrinted,
            $template,
            [
                'credential_ids' => $credentials->pluck('id')->all(),
                'count' => $credentials->count(),
            ],
            auth()->user(),
            $school,
        );

        return $printer->download($template, $items, 'id-cards-'.$school->id);
    }

    public function issueAndPrint(
        Request $request,
        IssueIdCredential $issue,
        IdCardPdfPrinter $printer,
        RecordAuditEvent $audit,
    ): Response|RedirectResponse {
        $this->authorize('create', IdCredential::class);

        $school = current_school();
        $validated = $request->validate([
            'subject_type' => ['required', 'in:student_record,staff_profile'],
            'subject_id' => ['required', 'integer'],
        ]);

        $subjectType = IdCredentialSubjectType::from($validated['subject_type']);
        $this->assertSubjectExists($subjectType, (int) $validated['subject_id'], $school->id);

        $template = IdCardTemplate::query()
            ->where('school_id', $school->id)
            ->where('is_default', true)
            ->first();

        if ($template === null) {
            return back()->with('danger', 'Save an ID card template before issuing a printable card.');
        }

        try {
            $issued = $issue->issue($subjectType, (int) $validated['subject_id'], $school, auth()->user());
        } catch (InvalidArgumentException $exception) {
            return back()->with('danger', $exception->getMessage());
        }

        $this->authorize('print', $issued['credential']);

        $audit->record(
            AuditAction::IdCardsPrinted,
            $issued['credential'],
            [
                'credential_ids' => [$issued['credential']->id],
                'count' => 1,
                'with_qr' => true,
            ],
            auth()->user(),
            $school,
        );

        return $printer->download(
            $template,
            [['credential' => $issued['credential'], 'token' => $issued['token']]],
            'id-card-'.$issued['credential']->card_number,
        );
    }

    private function assertSubjectExists(IdCredentialSubjectType $type, int $subjectId, int $schoolId): void
    {
        $exists = match ($type) {
            IdCredentialSubjectType::StudentRecord => StudentRecord::query()
                ->whereKey($subjectId)
                ->where('school_id', $schoolId)
                ->exists(),
            IdCredentialSubjectType::StaffProfile => StaffProfile::query()
                ->whereKey($subjectId)
                ->where('school_id', $schoolId)
                ->exists(),
            IdCredentialSubjectType::AuthorisedPickup => false,
        };

        if (!$exists) {
            throw new InvalidArgumentException('That person is not on this campus.');
        }
    }
}
