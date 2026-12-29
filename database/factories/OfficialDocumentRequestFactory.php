<?php

namespace Database\Factories;

use App\Enums\OfficialDocumentRequestStatus;
use App\Enums\OfficialDocumentTemplate;
use App\Models\OfficialDocumentRequest;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfficialDocumentRequest>
 */
class OfficialDocumentRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_record_id' => StudentRecord::factory(),
            'school_id' => fn (array $attributes): ?int => StudentRecord::query()->find($attributes['student_record_id'])?->school_id,
            'subject_user_id' => fn (array $attributes): ?int => StudentRecord::query()->find($attributes['student_record_id'])?->user_id,
            'requested_by' => fn (array $attributes): int => $attributes['subject_user_id'],
            'template' => OfficialDocumentTemplate::BonafideCertificate,
            'purpose' => 'Passport application',
            'status' => OfficialDocumentRequestStatus::Pending,
        ];
    }
}
