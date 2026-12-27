<?php

namespace App\Models;

use App\Enums\Autom8OutboxStatus;
use Database\Factories\Autom8OutboxEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed> $payload
 * @property Autom8OutboxStatus $status
 */
class Autom8OutboxEvent extends Model
{
    /** @use HasFactory<Autom8OutboxEventFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_whatsapp_channel_id',
        'idempotency_key',
        'correlation_id',
        'event_type',
        'payload',
        'resolution_warnings',
        'status',
        'attempts',
        'last_error',
        'autom8_message_id',
        'delivered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'resolution_warnings' => 'array',
            'status' => Autom8OutboxStatus::class,
            'attempts' => 'integer',
            'delivered_at' => 'datetime',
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
