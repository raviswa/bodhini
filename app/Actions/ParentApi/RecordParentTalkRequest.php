<?php

namespace App\Actions\ParentApi;

use App\Actions\Autom8\RecordAutom8HandoffRequest;
use App\Exceptions\InvalidValueException;
use App\Models\StudentRecord;
use App\Models\User;
use App\Models\WhatsappHandoffRequest;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Support\Str;

class RecordParentTalkRequest
{
    public function __construct(
        private GuardianChildAccess $access,
        private RecordAutom8HandoffRequest $recordHandoff,
    ) {}

    public function record(User $guardian, StudentRecord $enrollment, ?string $reason = null): WhatsappHandoffRequest
    {
        if (!$this->access->guardianCanViewEnrollment($guardian, $enrollment)) {
            throw new InvalidValueException('This guardian cannot contact this campus about this child.');
        }

        $school = $enrollment->school;
        $organization = $school?->organization;

        if ($school === null || $organization === null) {
            throw new InvalidValueException('This child has no campus organization.');
        }

        return $this->recordHandoff->record(
            $school,
            $organization,
            (string) Str::ulid(),
            (string) $guardian->phone,
            $reason,
            null,
            $enrollment,
        );
    }
}
