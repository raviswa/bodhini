<?php

namespace App\Models;

use App\Enums\ParentFeePaymentIntentStatus;
use App\Traits\InSchool;
use Database\Factories\ParentFeePaymentIntentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A guardian's attempt to pay a child's outstanding programme fees online.
 *
 * @property int $id
 * @property string $public_id
 * @property int $school_id
 * @property int $student_record_id
 * @property int $guardian_user_id
 * @property int $amount_paise
 * @property string $currency
 * @property string $provider
 * @property string $provider_order_id
 * @property ParentFeePaymentIntentStatus $status
 * @property int|null $confirmed_receipt_id
 * @property Carbon $expires_at
 */
class ParentFeePaymentIntent extends Model
{
    /** @use HasFactory<ParentFeePaymentIntentFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'public_id',
        'school_id',
        'student_record_id',
        'guardian_user_id',
        'amount_paise',
        'currency',
        'provider',
        'provider_order_id',
        'status',
        'confirmed_receipt_id',
        'expires_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'currency' => 'INR',
        'status' => 'created',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $intent): void {
            if ($intent->public_id === null) {
                $intent->public_id = (string) Str::ulid();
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
            'status' => ParentFeePaymentIntentStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_user_id');
    }

    /**
     * @return BelongsTo<StudentFeeReceipt, $this>
     */
    public function confirmedReceipt(): BelongsTo
    {
        return $this->belongsTo(StudentFeeReceipt::class, 'confirmed_receipt_id');
    }
}
