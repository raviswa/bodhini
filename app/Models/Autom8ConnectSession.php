<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Autom8ConnectSession extends Model
{
    protected $fillable = [
        'organization_id',
        'school_id',
        'tenant_whatsapp_channel_id',
        'campus_key',
        'state',
        'admin_user_id',
        'autom8_connect_session_id',
        'connect_url',
        'expires_at',
        'callback_workspace_id',
        'callback_channel_id',
        'callback_received_at',
        'claimed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'callback_received_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isClaimable(): bool
    {
        return $this->claimed_at === null
            && !$this->isExpired()
            && $this->callback_received_at !== null
            && $this->autom8_connect_session_id !== null;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<TenantWhatsappChannel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(TenantWhatsappChannel::class, 'tenant_whatsapp_channel_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}
