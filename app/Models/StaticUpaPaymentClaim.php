<?php

namespace App\Models;

use App\Enums\StaticUpaClaimStatus;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class StaticUpaPaymentClaim extends Model
{
    use InSchool;

    protected $fillable = [
        'public_id',
        'school_id',
        'student_record_id',
        'guardian_user_id',
        'amount_paise',
        'utr',
        'screenshot_path',
        'status',
        'matched_statement_line_id',
        'confirmed_receipt_id',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $claim): void {
            if ($claim->public_id === null) {
                $claim->public_id = (string) Str::ulid();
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
            'status' => StaticUpaClaimStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_user_id');
    }

    public function matchedLine(): BelongsTo
    {
        return $this->belongsTo(BankStatementLine::class, 'matched_statement_line_id');
    }

    public function confirmedReceipt(): BelongsTo
    {
        return $this->belongsTo(StudentFeeReceipt::class, 'confirmed_receipt_id');
    }
}
