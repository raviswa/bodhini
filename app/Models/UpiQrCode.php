<?php

namespace App\Models;

use App\Enums\UpiQrCodeStatus;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property UpiQrCodeStatus $status
 * @property Carbon $close_by
 */
class UpiQrCode extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'fee_payment_order_id',
        'provider',
        'provider_qr_ref',
        'status',
        'payment_amount_paise',
        'close_by',
        'image_url',
        'closed_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'provider' => 'razorpay',
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UpiQrCodeStatus::class,
            'payment_amount_paise' => 'integer',
            'close_by' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function feePaymentOrder(): BelongsTo
    {
        return $this->belongsTo(FeePaymentOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(UpiPayment::class);
    }

    public function isExpiredAtClock(): bool
    {
        return $this->close_by->isPast();
    }
}
