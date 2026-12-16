<?php

namespace App\Actions\Admissions;

use App\Actions\Autom8\EnqueueAutom8PartnerEvent;
use App\Exceptions\Autom8SendBlockedException;
use App\Models\AdmissionEnquiry;
use App\Models\Autom8OutboxEvent;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Facades\Log;

/**
 * Confirm a booked campus tour with the family on WhatsApp.
 *
 * A campus without a connected channel, or one that cannot send, is not an
 * error: the booking stands and staff confirm by hand.
 */
class QueueAdmissionTourConfirmation
{
    public function __construct(
        private TenantWhatsappChannelResolver $channels,
        private EnqueueAutom8PartnerEvent $enqueue,
        private ParentApiPhone $phones,
    ) {}

    public function queue(AdmissionEnquiry $enquiry): ?Autom8OutboxEvent
    {
        $visitAt = $enquiry->visit_at;
        $recipient = $this->phones->normalize((string) $enquiry->contact_phone);

        if ($visitAt === null || $recipient === '') {
            return null;
        }

        $school = School::query()->with('organization')->find($enquiry->school_id);
        $channel = $school?->organization === null ? null : $this->channels->forCampus($school->organization, $school);

        if ($school === null || $channel === null) {
            return null;
        }

        try {
            return $this->enqueue->enqueue(
                $channel,
                'tour_confirmation',
                'en',
                $recipient,
                TenantWhatsappChannel::campusKeyForSchool($school),
                [
                    'guardian_name' => (string) $enquiry->contact_name,
                    'campus_name' => (string) $school->name,
                    'tour_at' => school_time($visitAt, $school)?->format('j M Y, g:i A') ?? '',
                ],
                $this->idempotencyKey($enquiry),
            );
        } catch (Autom8SendBlockedException $exception) {
            Log::info('Tour confirmation not sent.', [
                'admission_enquiry_id' => $enquiry->id,
                'reason' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * One confirmation per enquiry and tour time, in the 26 characters the outbox allows.
     */
    private function idempotencyKey(AdmissionEnquiry $enquiry): string
    {
        return strtoupper(substr(hash('sha256', 'tour_confirmation:'.$enquiry->id.':'.$enquiry->visit_at?->getTimestamp()), 0, 26));
    }
}
