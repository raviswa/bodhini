<?php

namespace App\Models;

use App\Enums\UpiRefundReason;
use App\Enums\UpiRefundStatus;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpiRefund extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'fee_payment_order_id',
        'upi_payment_id',
        'provider',
        'provider_refund_id',
        'reason',
        'status',
        'amount_paise',
        'attempts',
        'last_error',
        'refunded_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'provider' => 'razorpay',
        'status' => 'initiated',
        'attempts' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => UpiRefundReason::class,
            'status' => UpiRefundStatus::class,
            'amount_paise' => 'integer',
            'attempts' => 'integer',
            'refunded_at' => 'datetime',
        ];
    }

    public function feePaymentOrder(): BelongsTo
    {
        return $this->belongsTo(FeePaymentOrder::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(UpiPayment::class, 'upi_payment_id');
    }
}
