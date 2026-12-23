<?php

namespace App\Models;

use App\Enums\StudentFeeLedgerEntryType;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use RuntimeException;

/**
 * One append-only line on a child's programme fee ledger.
 */
class StudentFeeLedgerEntry extends Model
{
    use InSchool;

    public const UPDATED_AT = null;

    protected $fillable = [
        'organization_id',
        'school_id',
        'student_record_id',
        'program_id',
        'program_participation_id',
        'program_fee_template_id',
        'entry_type',
        'amount_paise',
        'description',
        'effective_on',
        'source_type',
        'source_id',
        'reversal_of_id',
        'gst_meta',
        'context',
        'posted_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_type' => StudentFeeLedgerEntryType::class,
            'amount_paise' => 'integer',
            'effective_on' => 'date:Y-m-d',
            'gst_meta' => 'array',
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Fee ledger lines cannot be changed. Post a reversal instead.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('Fee ledger lines cannot be deleted.');
        });
    }

    public function signedAmountPaise(): int
    {
        $type = $this->entry_type;

        if (!$type instanceof StudentFeeLedgerEntryType) {
            return 0;
        }

        if ($type === StudentFeeLedgerEntryType::Adjustment) {
            $credit = (bool) ($this->context['credit'] ?? false);

            return $credit ? -$this->amount_paise : $this->amount_paise;
        }

        return $this->amount_paise * $type->signedMultiplier();
    }

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    /**
     * @return BelongsTo<ProgramParticipation, $this>
     */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(ProgramParticipation::class, 'program_participation_id');
    }

    /**
     * @return HasMany<StudentFeeLedgerEntry, $this>
     */
    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }

    /**
     * @return BelongsTo<ProgramFeeTemplate, $this>
     */
    public function feeTemplate(): BelongsTo
    {
        return $this->belongsTo(ProgramFeeTemplate::class, 'program_fee_template_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasOne<StudentFeeReceipt, $this>
     */
    public function receipt(): HasOne
    {
        return $this->hasOne(StudentFeeReceipt::class, 'ledger_entry_id');
    }
}
