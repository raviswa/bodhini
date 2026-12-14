<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Autom8ChannelUsageSnapshot extends Model
{
    protected $fillable = [
        'tenant_whatsapp_channel_id',
        'period_from',
        'period_to',
        'usage_payload',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'usage_payload' => 'array',
            'synced_at' => 'datetime',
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
