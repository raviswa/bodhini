<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolPaymentSetting extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'razorpay_upi_qr_enabled',
        'razorpay_key_id',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
        'static_upa_enabled',
        'static_upa_vpa',
        'static_upa_payee_name',
        'qr_validity_minutes',
        'order_hold_minutes',
        'pending_grace_minutes',
        'max_qr_reissues',
        'late_review_minutes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'razorpay_upi_qr_enabled' => 'boolean',
            'razorpay_key_id' => 'encrypted',
            'razorpay_key_secret' => 'encrypted',
            'razorpay_webhook_secret' => 'encrypted',
            'static_upa_enabled' => 'boolean',
            'qr_validity_minutes' => 'integer',
            'order_hold_minutes' => 'integer',
            'pending_grace_minutes' => 'integer',
            'max_qr_reissues' => 'integer',
            'late_review_minutes' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function razorpayUpiQrReady(): bool
    {
        return $this->razorpay_upi_qr_enabled
            && filled($this->razorpay_key_id)
            && filled($this->razorpay_key_secret)
            && filled($this->razorpay_webhook_secret);
    }

    public function staticUpaReady(): bool
    {
        return $this->static_upa_enabled && filled($this->static_upa_vpa);
    }

    public function staticUpaUri(int $amountPaise): ?string
    {
        if (!$this->staticUpaReady() || $amountPaise <= 0) {
            return null;
        }

        $query = http_build_query([
            'pa' => $this->static_upa_vpa,
            'pn' => $this->static_upa_payee_name ?: 'School',
            'am' => number_format($amountPaise / 100, 2, '.', ''),
            'cu' => 'INR',
        ]);

        return 'upi://pay?'.$query;
    }

    public function qrValidityMinutes(): int
    {
        return $this->clamp('qr_validity_minutes');
    }

    public function orderHoldMinutes(): int
    {
        return $this->clamp('order_hold_minutes');
    }

    public function pendingGraceMinutes(): int
    {
        return $this->clamp('pending_grace_minutes');
    }

    public function maxQrReissues(): int
    {
        return $this->clamp('max_qr_reissues');
    }

    public function lateReviewMinutes(): int
    {
        return $this->clamp('late_review_minutes');
    }

    private function clamp(string $key): int
    {
        $value = (int) ($this->{$key} ?? config("razorpay_upi_qr.defaults.{$key}"));
        [$min, $max] = config("razorpay_upi_qr.limits.{$key}");

        return max((int) $min, min((int) $max, $value));
    }
}
