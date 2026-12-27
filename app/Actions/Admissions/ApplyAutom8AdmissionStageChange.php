<?php

namespace App\Actions\Admissions;

use App\Enums\AdmissionEnquiryStatus;
use App\Models\AdmissionEnquiry;
use App\Models\Organization;
use InvalidArgumentException;
use Throwable;

class ApplyAutom8AdmissionStageChange
{
    public function __construct(private AdvanceAdmissionEnquiry $advanceAdmissionEnquiry) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function apply(Organization $organization, array $data): AdmissionEnquiry
    {
        $leadExternalId = (string) ($data['lead_external_id'] ?? '');
        $requested = AdmissionEnquiryStatus::fromAutom8Stage((string) ($data['requested_stage'] ?? ''));
        $requestId = isset($data['request_id']) ? (string) $data['request_id'] : null;

        if ($leadExternalId === '' || $requested === null) {
            throw new InvalidArgumentException('stage_change_invalid');
        }

        $enquiry = AdmissionEnquiry::query()
            ->where('organization_id', $organization->id)
            ->where('public_id', $leadExternalId)
            ->first();

        if ($enquiry === null) {
            throw new InvalidArgumentException('enquiry_not_found');
        }

        $enquiry->forceFill([
            'stage_change_status' => 'pending',
            'stage_change_requested_stage' => $requested->value,
            'stage_change_request_id' => $requestId,
            'stage_change_error' => null,
            'stage_change_expires_at' => now()->addDay(),
        ])->save();

        try {
            if ($enquiry->status !== $requested) {
                $enquiry = $this->advanceAdmissionEnquiry->advance($enquiry, $requested);
            }

            $enquiry->forceFill([
                'stage_change_status' => 'applied',
                'stage_change_error' => null,
            ])->save();

            return $enquiry;
        } catch (Throwable $exception) {
            $enquiry->forceFill([
                'stage_change_status' => 'failed',
                'stage_change_error' => mb_substr($exception->getMessage(), 0, 255),
            ])->save();

            throw $exception;
        }
    }
}
