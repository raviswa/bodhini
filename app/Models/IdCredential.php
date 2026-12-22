<?php

namespace App\Models;

use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Traits\InSchool;
use Database\Factories\IdCredentialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Opaque attendance / ID credential for a child or staff member at one campus.
 *
 * @property IdCredentialSubjectType $subject_type
 * @property IdCredentialStatus $status
 * @property array<string, mixed>|null $meta
 * @property Carbon|null $issued_at
 */
class IdCredential extends Model
{
    /** @use HasFactory<IdCredentialFactory> */
    use HasFactory;

    use InSchool;

    /** @var list<string> */
    protected $hidden = [
        'token_hash',
        'token_ciphertext',
    ];

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'school_id',
        'subject_type',
        'subject_id',
        'token_hash',
        'token_ciphertext',
        'status',
        'card_number',
        'issued_at',
        'activated_at',
        'replaced_at',
        'deactivated_at',
        'replaced_by_id',
        'issued_by',
        'deactivated_by',
        'replacement_reason',
        'photo_snapshot_path',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject_type' => IdCredentialSubjectType::class,
            'status' => IdCredentialStatus::class,
            'issued_at' => 'datetime',
            'activated_at' => 'datetime',
            'replaced_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    /**
     * @return HasMany<IdCredentialEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(IdCredentialEvent::class, 'credential_id');
    }

    public function isScannable(): bool
    {
        return $this->status->isScannable();
    }

    public function printableToken(): ?string
    {
        if (!is_string($this->token_ciphertext) || $this->token_ciphertext === '') {
            return null;
        }

        try {
            $token = decrypt($this->token_ciphertext);
        } catch (\Throwable) {
            return null;
        }

        return is_string($token) && $token !== '' ? $token : null;
    }
}
