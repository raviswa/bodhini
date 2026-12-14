<?php

namespace App\Models;

use App\Enums\ScannerDeviceStatus;
use App\Traits\InSchool;
use Database\Factories\ScannerDeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Staff phone/tablet registered to submit QR attendance scans.
 *
 * @property ScannerDeviceStatus $status
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $revoked_at
 */
class ScannerDevice extends Model
{
    /** @use HasFactory<ScannerDeviceFactory> */
    use HasFactory;

    use InSchool;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'school_id',
        'name',
        'device_uuid',
        'user_id',
        'api_token_hash',
        'status',
        'last_seen_at',
        'registered_by',
        'default_program_id',
        'platform',
        'app_version',
        'revoked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ScannerDeviceStatus::class,
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ScannerDeviceStatus::Active;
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function defaultProgram(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'default_program_id');
    }

    /**
     * @return HasMany<OfflineScanBatch, $this>
     */
    public function offlineBatches(): HasMany
    {
        return $this->hasMany(OfflineScanBatch::class);
    }
}
