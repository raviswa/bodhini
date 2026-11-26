<?php

namespace App\Services\Subscription;

use Illuminate\Support\Str;

/**
 * The commercial plan attached to an organization.
 */
readonly class SubscriptionPlan
{
    public function __construct(
        public ?string $code,
        public ?int $maxCampuses,
        public ?int $maxChildren,
        public string $label,
    ) {}

    /**
     * Build a plan from organization columns when no remote catalogue exists.
     */
    public static function fromOrganizationColumns(?string $code, ?int $maxCampuses, ?int $maxChildren): self
    {
        $normalized = filled($code) ? $code : null;

        return new self(
            code: $normalized,
            maxCampuses: $maxCampuses,
            maxChildren: $maxChildren,
            label: $normalized === null ? 'Unspecified' : Str::of($normalized)->replace('_', ' ')->title()->toString(),
        );
    }
}
