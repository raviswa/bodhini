<?php

namespace App\Models;

use App\Enums\IdCredentialEventAction;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Append-only lifecycle event for an ID credential.
 *
 * @property array<string, mixed>|null $context
 */
class IdCredentialEvent extends Model
{
    use InSchool;

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'credential_id',
        'organization_id',
        'school_id',
        'action',
        'actor_id',
        'reason',
        'context',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => IdCredentialEventAction::class,
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new RuntimeException('ID credential events are append-only.');
        });

        static::deleting(function (): never {
            throw new RuntimeException('ID credential events are append-only.');
        });
    }

    /**
     * @return BelongsTo<IdCredential, $this>
     */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(IdCredential::class, 'credential_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
