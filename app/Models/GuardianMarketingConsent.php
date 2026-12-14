<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardianMarketingConsent extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'phone_e164',
        'opted_in_at',
        'opted_out_at',
        'source',
        'wording_version',
        'consent_ref',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opted_in_at' => 'datetime',
            'opted_out_at' => 'datetime',
        ];
    }

    public function hasMarketingOptIn(): bool
    {
        return $this->opted_in_at !== null && $this->opted_out_at === null;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
