<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A numbered receipt for a manual programme fee payment.
 */
class StudentFeeReceipt extends Model
{
    use InSchool;

    protected $fillable = [
        'organization_id',
        'school_id',
        'operating_entity_id',
        'student_record_id',
        'ledger_entry_id',
        'receipt_number',
        'financial_year_start',
        'amount_paise',
        'payment_method',
        'payment_reference',
        'gst_rate_bps',
        'gst_paise',
        'issued_at',
        'issued_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'financial_year_start' => 'integer',
            'amount_paise' => 'integer',
            'gst_rate_bps' => 'integer',
            'gst_paise' => 'integer',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<StudentFeeLedgerEntry, $this>
     */
    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(StudentFeeLedgerEntry::class, 'ledger_entry_id');
    }

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }
}
