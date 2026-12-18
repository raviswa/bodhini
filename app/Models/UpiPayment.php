<?php

namespace App\Models;

use App\Enums\UpiPaymentRank;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property UpiPaymentRank $rank
 */
class UpiPayment extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'fee_payment_order_id',
        'upi_qr_code_id',
        'provider',
        'provider_txn_id',
        'rank',
        'amount_paise',
        'fee_paise',
        'net_paise',
        'utr',
        'payer_vpa_masked',
        'is_duplicate',
        'is_late',
        'is_mismatch',
        'is_manual',
        'sole_success_marker',
        'raw_payload',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'provider' => 'razorpay',
        'rank' => 'pending',
        'is_duplicate' => false,
        'is_late' => false,
        'is_mismatch' => false,
        'is_manual' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => UpiPaymentRank::class,
            'amount_paise' => 'integer',
            'fee_paise' => 'integer',
            'net_paise' => 'integer',
            'is_duplicate' => 'boolean',
            'is_late' => 'boolean',
            'is_mismatch' => 'boolean',
            'is_manual' => 'boolean',
            'sole_success_marker' => 'integer',
            'raw_payload' => 'array',
        ];
    }

    public function feePaymentOrder(): BelongsTo
    {
        return $this->belongsTo(FeePaymentOrder::class);
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(UpiQrCode::class, 'upi_qr_code_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(UpiRefund::class);
    }
}
