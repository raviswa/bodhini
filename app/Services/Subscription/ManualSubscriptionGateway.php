<?php

namespace App\Services\Subscription;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\SubscriptionGateway;
use App\Enums\AuditAction;
use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\OrganizationSubscriptionEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Platform-driven subscription changes with no payment provider.
 */
class ManualSubscriptionGateway implements SubscriptionGateway
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function syncStatus(Organization $organization): void
    {
        // Manual billing has nothing remote to pull.
    }

    public function currentPlan(Organization $organization): SubscriptionPlan
    {
        return SubscriptionPlan::fromOrganizationColumns(
            $organization->plan_code,
            $organization->max_campuses,
            $organization->max_children,
        );
    }

    public function apply(Organization $organization, array $attributes, ?User $actor = null): Organization
    {
        return DB::transaction(function () use ($organization, $attributes, $actor): Organization {
            $status = $attributes['status'];
            $previousStatus = $organization->subscription_status;
            $previousTrialEnd = $organization->trial_ends_at?->toDateString();
            $previousPlan = $organization->plan_code;
            $previousMaxCampuses = $organization->max_campuses;
            $previousMaxChildren = $organization->max_children;

            $trialEndsAt = array_key_exists('trial_ends_at', $attributes)
                ? $this->normalizeTrialEnd($attributes['trial_ends_at'])
                : $organization->trial_ends_at;

            $organization->subscription_status = $status;
            $organization->trial_ends_at = $trialEndsAt;

            if (array_key_exists('plan_code', $attributes)) {
                $organization->plan_code = filled($attributes['plan_code'] ?? null)
                    ? (string) $attributes['plan_code']
                    : null;
            }

            if (array_key_exists('max_campuses', $attributes)) {
                $organization->max_campuses = $attributes['max_campuses'];
            }

            if (array_key_exists('max_children', $attributes)) {
                $organization->max_children = $attributes['max_children'];
            }

            if (!$organization->isDirty([
                'subscription_status',
                'trial_ends_at',
                'plan_code',
                'max_campuses',
                'max_children',
            ])) {
                return $organization;
            }

            $organization->save();

            OrganizationSubscriptionEvent::query()->create([
                'organization_id' => $organization->id,
                'from_status' => $previousStatus,
                'to_status' => $status,
                'plan_code' => $organization->plan_code,
                'actor_id' => $actor?->id ?? auth()->id(),
                'reason' => $attributes['reason'] ?? null,
                'context' => [
                    'trial_ends_at' => $trialEndsAt?->toDateString(),
                    'previous_trial_ends_at' => $previousTrialEnd,
                    'previous_plan_code' => $previousPlan,
                    'previous_max_campuses' => $previousMaxCampuses,
                    'previous_max_children' => $previousMaxChildren,
                    'max_campuses' => $organization->max_campuses,
                    'max_children' => $organization->max_children,
                    'gateway' => 'manual',
                ],
            ]);

            $this->recordAuditEvent->record(
                AuditAction::OrganizationSubscriptionChanged,
                $organization,
                [
                    'organization_id' => $organization->id,
                    'from' => $previousStatus->value,
                    'to' => $status->value,
                    'trial_ends_at' => $trialEndsAt?->toDateString(),
                    'previous_trial_ends_at' => $previousTrialEnd,
                    'plan_code' => $organization->plan_code,
                    'max_campuses' => $organization->max_campuses,
                    'max_children' => $organization->max_children,
                ],
                $actor,
            );

            return $organization->refresh();
        }, attempts: 3);
    }

    private function normalizeTrialEnd(Carbon|string|null $trialEndsAt): ?Carbon
    {
        if ($trialEndsAt === null || $trialEndsAt === '') {
            return null;
        }

        return Carbon::parse($trialEndsAt)->startOfDay();
    }
}
