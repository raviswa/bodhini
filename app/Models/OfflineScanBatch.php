<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One offline upload from a scanner device.
 *
 * @property array<string, mixed>|null $meta
 * @property Carbon $uploaded_at
 */
class OfflineScanBatch extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'scanner_device_id',
        'uploaded_at',
        'event_count',
        'status',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'event_count' => 'integer',
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ScannerDevice, $this>
     */
    public function scannerDevice(): BelongsTo
    {
        return $this->belongsTo(ScannerDevice::class);
    }
}
