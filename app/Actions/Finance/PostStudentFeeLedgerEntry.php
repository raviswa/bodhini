<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\StudentFeeLedgerEntryType;
use App\Exceptions\InvalidValueException;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentRecord;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Append one signed line to the academy fee ledger.
 */
class PostStudentFeeLedgerEntry
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array<string, mixed>|null  $context
     * @param  array<string, mixed>|null  $gstMeta
     *
     * @throws InvalidValueException
     */
    public function post(
        StudentRecord $enrollment,
        StudentFeeLedgerEntryType $entryType,
        int $amountPaise,
        string $description,
        ?User $actor = null,
        ?CarbonInterface $effectiveOn = null,
        ?ProgramParticipation $participation = null,
        ?ProgramFeeTemplate $template = null,
        ?Model $source = null,
        ?array $context = null,
        ?array $gstMeta = null,
        ?StudentFeeLedgerEntry $reversalOf = null,
    ): StudentFeeLedgerEntry {
        if ($amountPaise <= 0) {
            throw new InvalidValueException('Amount must be more than zero paise.');
        }

        if ($enrollment->school_id !== current_school_id()) {
            throw new InvalidValueException('This learner does not attend this school.');
        }

        $actor ??= auth()->user();
        $school = School::query()->findOrFail($enrollment->school_id);
        $organizationId = $school->organization_id;

        if ($organizationId === null) {
            throw new InvalidValueException('This campus must belong to an organization before fees can be posted.');
        }

        return DB::transaction(function () use (
            $enrollment,
            $entryType,
            $amountPaise,
            $description,
            $actor,
            $effectiveOn,
            $participation,
            $template,
            $source,
            $context,
            $gstMeta,
            $reversalOf,
            $organizationId,
            $school,
        ): StudentFeeLedgerEntry {
            $entry = StudentFeeLedgerEntry::query()->create([
                'organization_id' => $organizationId,
                'school_id' => $school->id,
                'student_record_id' => $enrollment->id,
                'program_id' => $participation?->program_id ?? $template?->program_id,
                'program_participation_id' => $participation?->id,
                'program_fee_template_id' => $template?->id,
                'entry_type' => $entryType,
                'amount_paise' => $amountPaise,
                'description' => $description,
                'effective_on' => ($effectiveOn ?? now())->toDateString(),
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'reversal_of_id' => $reversalOf?->id,
                'gst_meta' => $gstMeta,
                'context' => $context,
                'posted_by' => $actor?->id,
            ]);

            $this->audit->record(AuditAction::StudentFeeLedgerPosted, $entry, [
                'entry_type' => $entryType->value,
                'amount_paise' => $amountPaise,
            ], $actor);

            return $entry;
        });
    }
}
