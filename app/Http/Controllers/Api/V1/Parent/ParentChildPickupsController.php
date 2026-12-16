<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\Identity\DeleteAuthorisedPickup;
use App\Actions\Identity\SaveAuthorisedPickup;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\AuthorisedPickup;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentPickupAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Let a linked guardian list, add, change and remove the people who may collect a child.
 */
class ParentChildPickupsController extends Controller
{
    public function __construct(
        private GuardianChildAccess $access,
        private ParentPickupAccess $pickupAccess,
    ) {}

    public function index(Request $request, StudentRecord $studentRecord): JsonResponse
    {
        $this->authorizeEnrollment($request, $studentRecord);

        $pickups = AuthorisedPickup::query()
            ->where('student_record_id', $studentRecord->id)
            ->where('school_id', $studentRecord->school_id)
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (AuthorisedPickup $pickup): array => $this->present($pickup))
            ->values();

        return response()->json(['data' => $pickups]);
    }

    public function store(Request $request, StudentRecord $studentRecord, SaveAuthorisedPickup $save): JsonResponse
    {
        $this->authorizeEnrollment($request, $studentRecord);

        $pickup = $this->run(fn (): AuthorisedPickup => $save->create($studentRecord, $this->validated($request), $request->user()), $studentRecord);

        return response()->json(['data' => $this->present($pickup)], Response::HTTP_CREATED);
    }

    public function update(Request $request, StudentRecord $studentRecord, AuthorisedPickup $pickup, SaveAuthorisedPickup $save): JsonResponse
    {
        $this->authorizeEnrollment($request, $studentRecord);
        abort_unless($this->pickupAccess->pickupBelongsToEnrollment($pickup, $studentRecord), 404);

        $pickup = $this->run(fn (): AuthorisedPickup => $save->update($pickup, $this->validated($request), $request->user()), $studentRecord);

        return response()->json(['data' => $this->present($pickup)]);
    }

    public function destroy(Request $request, StudentRecord $studentRecord, AuthorisedPickup $pickup, DeleteAuthorisedPickup $delete): JsonResponse|Response
    {
        $this->authorizeEnrollment($request, $studentRecord);
        abort_unless($this->pickupAccess->pickupBelongsToEnrollment($pickup, $studentRecord), 404);

        $this->run(function () use ($delete, $pickup, $request): void {
            $delete->delete($pickup, $request->user());
        }, $studentRecord);

        return response()->noContent();
    }

    private function authorizeEnrollment(Request $request, StudentRecord $studentRecord): void
    {
        abort_unless($this->access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);
        abort_unless($this->pickupAccess->campusHasPickupVerification($studentRecord), 404);
    }

    /**
     * Run a pickup write inside the learner's campus, because the actions check the working school.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function run(callable $callback, StudentRecord $studentRecord): mixed
    {
        school_context()->set($studentRecord->school, remember: false);

        try {
            return $callback();
        } catch (InvalidValueException $exception) {
            abort(response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY));
        }
    }

    /**
     * @return array{name: string, phone?: string|null, relationship?: string|null, notes?: string|null}
     */
    private function validated(Request $request): array
    {
        /** @var array{name: string, phone?: string|null, relationship?: string|null, notes?: string|null} */
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }

    /**
     * @return array{id: int, name: string, phone: string|null, relationship: string|null, notes: string|null}
     */
    private function present(AuthorisedPickup $pickup): array
    {
        return [
            'id' => $pickup->id,
            'name' => $pickup->name,
            'phone' => $pickup->phone,
            'relationship' => $pickup->relationship,
            'notes' => $pickup->notes,
        ];
    }
}
