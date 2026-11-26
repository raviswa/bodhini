<?php

namespace App\Traits;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Scope organization-owned rows the same way InSchool scopes campus rows.
 */
trait InOrganization
{
    public static function bootInOrganization(): void
    {
        static::creating(function (Model $model): void {
            if ($model->getAttribute('organization_id') !== null) {
                return;
            }

            $organizationId = current_organization_id();

            if ($organizationId !== null) {
                $model->setAttribute('organization_id', $organizationId);
            }
        });
    }

    /**
     * @param  Builder  $query
     */
    public function scopeInOrganization($query, Organization|int|null $organization = null): Builder
    {
        $organizationId = $organization instanceof Organization
            ? $organization->id
            : ($organization ?? current_organization_id());

        return $query->where($this->getTable().'.organization_id', $organizationId);
    }
}
