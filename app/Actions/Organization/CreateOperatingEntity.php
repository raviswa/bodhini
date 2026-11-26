<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\OperatingEntityStatus;
use App\Enums\SubscriptionPayer;
use App\Models\OperatingEntity;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Create a legal operating entity under a brand (owned default or franchisee).
 */
class CreateOperatingEntity
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{
     *     name?: string|null,
     *     code?: string|null,
     *     gstin?: string|null,
     *     timezone?: string|null,
     *     subscription_payer?: SubscriptionPayer|string|null,
     *     status?: OperatingEntityStatus|string|null,
     *     bank_meta?: array<string, mixed>|null
     * }  $attributes
     */
    public function create(Organization $organization, array $attributes = [], ?User $actor = null): OperatingEntity
    {
        return DB::transaction(function () use ($organization, $attributes, $actor): OperatingEntity {
            $payer = $attributes['subscription_payer'] ?? SubscriptionPayer::Brand;
            if (is_string($payer)) {
                $payer = SubscriptionPayer::from($payer);
            }

            $status = $attributes['status'] ?? OperatingEntityStatus::Active;
            if (is_string($status)) {
                $status = OperatingEntityStatus::from($status);
            }

            $entity = OperatingEntity::query()->create([
                'organization_id' => $organization->id,
                'name' => $attributes['name'] ?? $organization->name,
                'code' => $attributes['code'] ?? OperatingEntity::uniqueCodeFor($organization->id, $attributes['name'] ?? $organization->name),
                'gstin' => $attributes['gstin'] ?? $organization->gstin,
                'timezone' => $attributes['timezone'] ?? $organization->timezone ?? 'Asia/Kolkata',
                'subscription_payer' => $payer,
                'status' => $status,
                'bank_meta' => $attributes['bank_meta'] ?? null,
            ]);

            $this->recordAuditEvent->record(
                AuditAction::OperatingEntityCreated,
                $entity,
                [
                    'organization_id' => $organization->id,
                    'operating_entity_id' => $entity->id,
                    'subscription_payer' => $entity->subscription_payer->value,
                ],
                $actor,
            );

            return $entity;
        }, attempts: 3);
    }
}
