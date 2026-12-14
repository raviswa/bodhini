<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingLaunchAudit extends Model
{
    protected $fillable = [
        'organization_id',
        'tenant_whatsapp_channel_id',
        'user_id',
        'audience_ulid',
        'audience_size',
        'broadcast_ulid',
        'launched_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience_size' => 'integer',
            'launched_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
