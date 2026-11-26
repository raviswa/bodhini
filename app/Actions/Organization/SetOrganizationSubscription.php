<?php

namespace App\Actions\Organization;

use App\Contracts\SubscriptionGateway;
use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Move an organization between trial, active, past due, and suspended.
 *
 * Plan codes and campus/child limits travel with the same write so the
 * ManualSubscriptionGateway (and later Razorpay) stays the single path.
 */
class SetOrganizationSubscription
{
    public function __construct(private SubscriptionGateway $subscriptionGateway) {}

    /**
     * @param  array{
     *     plan_code?: string|null,
     *     max_campuses?: int|null,
     *     max_children?: int|null,
     *     reason?: string|null
     * }  $plan
     */
    public function set(
        Organization $organization,
        SubscriptionStatus $status,
        Carbon|string|null $trialEndsAt,
        ?User $actor = null,
        array $plan = [],
    ): Organization {
        return $this->subscriptionGateway->apply($organization, [
            'status' => $status,
            'trial_ends_at' => $trialEndsAt,
            ...$plan,
        ], $actor);
    }
}
