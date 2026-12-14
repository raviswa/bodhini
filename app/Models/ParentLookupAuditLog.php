<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentLookupAuditLog extends Model
{
    protected $fillable = [
        'organization_id',
        'tenant_whatsapp_channel_id',
        'correlation_id',
        'route',
        'phone_hash',
        'child_public_id',
        'verification_level',
        'logged_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
