<?php

namespace App\Actions\Admissions;

use App\Enums\AdmissionEnquirySource;
use App\Exceptions\InvalidValueException;
use App\Models\AdmissionEnquiry;
use App\Models\User;
use App\Models\WhatsappHandoffRequest;
use App\Services\ParentApi\ParentApiPhone;

class RecordWhatsappHandoffAsAdmissionEnquiry
{
    public function __construct(
        private RecordAdmissionEnquiry $recordAdmissionEnquiry,
        private ParentApiPhone $phones,
    ) {}

    /**
     * Staff decided this WhatsApp enquiry is an admission lead.
     */
    public function record(WhatsappHandoffRequest $handoff, User $actor): AdmissionEnquiry
    {
        if ($handoff->student_record_id !== null) {
            throw new InvalidValueException('This chat is already linked to a child at the school.');
        }

        $school = $handoff->school()->firstOrFail();
        $phone = $this->phones->normalize($handoff->guardian_phone);

        if ($phone === '') {
            throw new InvalidValueException('This WhatsApp enquiry has no phone number.');
        }

        $existing = AdmissionEnquiry::query()
            ->open()
            ->where('school_id', $school->id)
            ->whereIn('contact_phone', $this->phones->variants($phone))
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->recordAdmissionEnquiry->create($school, [
            'source' => AdmissionEnquirySource::Whatsapp,
            'external_lead_id' => 'handoff:'.$handoff->external_event_id,
            'contact_name' => 'Prospect',
            'contact_phone' => $phone,
            'notes' => filled($handoff->reason) ? 'WhatsApp enquiry: '.$handoff->reason : 'WhatsApp enquiry marked as an admission lead.',
        ], $actor);
    }
}
