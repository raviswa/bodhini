<?php

namespace App\Models;

use Database\Factories\Autom8WebhookEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Autom8WebhookEvent extends Model
{
    /** @use HasFactory<Autom8WebhookEventFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_whatsapp_channel_id',
        'autom8_event_id',
        'event_type',
        'payload',
        'received_at',
        'processed_at',
        'processing_error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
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
