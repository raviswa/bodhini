<?php

namespace App\Actions\Admissions;

use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Services\ParentApi\ParentApiPhone;

/**
 * Record a public website enquiry or admission application for one campus.
 */
class RecordPublicSchoolEnquiry
{
    public function __construct(
        private RecordAdmissionEnquiry $recordAdmissionEnquiry,
        private ParentApiPhone $phones,
    ) {}

    /**
     * @param  array{contact_name: string, contact_phone: string, child_name?: string|null, notes?: string|null, program_id?: int|null, status?: AdmissionEnquiryStatus|string|null}  $attributes
     */
    public function record(School $school, array $attributes): AdmissionEnquiry
    {
        $phone = $this->phones->normalize($attributes['contact_phone']);

        $open = AdmissionEnquiry::query()
            ->open()
            ->where('school_id', $school->id)
            ->whereIn('contact_phone', $this->phones->variants($phone))
            ->orderBy('id')
            ->first();

        if ($open !== null) {
            $open->fill([
                'contact_name' => $attributes['contact_name'],
                'child_name' => $attributes['child_name'] ?? $open->child_name,
                'program_id' => $attributes['program_id'] ?? $open->program_id,
                'notes' => $this->appendNote($open->notes, $attributes['notes'] ?? null),
            ])->save();

            return $open->refresh();
        }

        return $this->recordAdmissionEnquiry->create($school, [
            'source' => AdmissionEnquirySource::Website,
            'status' => $attributes['status'] ?? AdmissionEnquiryStatus::Enquiry,
            'contact_name' => $attributes['contact_name'],
            'contact_phone' => $phone,
            'child_name' => $attributes['child_name'] ?? null,
            'program_id' => $attributes['program_id'] ?? null,
            'notes' => $attributes['notes'] ?? null,
        ]);
    }

    private function appendNote(?string $existing, ?string $note): ?string
    {
        $note = trim((string) $note);

        if ($note === '') {
            return $existing;
        }

        if (!filled($existing)) {
            return $note;
        }

        return trim($existing."\n".$note);
    }
}
