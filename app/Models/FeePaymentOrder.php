<?php

namespace App\Models;

use App\Enums\FeePaymentOrderStatus;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property FeePaymentOrderStatus $upi_payment_status
 * @property Carbon|null $hold_expires_at
 */
class FeePaymentOrder extends Model
{
    use InSchool;

    protected $fillable = [
        'public_id',
        'school_id',
        'student_record_id',
        'guardian_user_id',
        'amount_paise',
        'currency',
        'upi_payment_status',
        'hold_expires_at',
        'active_qr_id',
        'qr_reissue_count',
        'pending_grace_until',
        'late_review_until',
        'confirmed_receipt_id',
        'paid_notified_at',
        'reminded_at_10m',
        'reminded_at_hold_minus_15m',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'currency' => 'INR',
        'upi_payment_status' => 'created',
        'qr_reissue_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $order): void {
            if ($order->public_id === null) {
                $order->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'upi_payment_status' => FeePaymentOrderStatus::class,
            'hold_expires_at' => 'datetime',
            'qr_reissue_count' => 'integer',
            'pending_grace_until' => 'datetime',
            'late_review_until' => 'datetime',
            'paid_notified_at' => 'datetime',
            'reminded_at_10m' => 'datetime',
            'reminded_at_hold_minus_15m' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_user_id');
    }

    public function activeQr(): BelongsTo
    {
        return $this->belongsTo(UpiQrCode::class, 'active_qr_id');
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(UpiQrCode::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(UpiPayment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(UpiRefund::class);
    }

    public function confirmedReceipt(): BelongsTo
    {
        return $this->belongsTo(StudentFeeReceipt::class, 'confirmed_receipt_id');
    }

    public function holdIsOpen(): bool
    {
        return $this->hold_expires_at === null || $this->hold_expires_at->isFuture();
    }
}
