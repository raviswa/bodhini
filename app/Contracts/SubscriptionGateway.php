<?php

namespace App\Contracts;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\User;
use App\Services\Subscription\SubscriptionPlan;
use Illuminate\Support\Carbon;

/**
 * How Bodhini learns and applies an organization's subscription.
 *
 * Phase 1 ships a manual gateway the platform administrator drives. A Razorpay
 * (or other) gateway can replace it later without changing callers.
 */
interface SubscriptionGateway
{
    /**
     * Refresh any remote state into the local organization row.
     */
    public function syncStatus(Organization $organization): void;

    /**
     * Describe the plan currently attached to the organization.
     */
    public function currentPlan(Organization $organization): SubscriptionPlan;

    /**
     * Apply a status (and optional plan / trial / limits) chosen by the platform.
     *
     * @param  array{
     *     status: SubscriptionStatus,
     *     trial_ends_at?: Carbon|string|null,
     *     plan_code?: string|null,
     *     max_campuses?: int|null,
     *     max_children?: int|null,
     *     reason?: string|null
     * }  $attributes
     */
    public function apply(Organization $organization, array $attributes, ?User $actor = null): Organization;
}
