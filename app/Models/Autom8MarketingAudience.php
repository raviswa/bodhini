<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Autom8MarketingAudience extends Model
{
    protected $fillable = [
        'organization_id',
        'tenant_whatsapp_channel_id',
        'campus_key',
        'name',
        'audience_ulid',
        'last_contact_count',
        'last_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_contact_count' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TenantWhatsappChannel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(TenantWhatsappChannel::class, 'tenant_whatsapp_channel_id');
    }
}
