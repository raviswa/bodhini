<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankStatementLine extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'bank_statement_upload_id',
        'txn_date',
        'amount_paise',
        'utr',
        'narration',
        'raw',
        'matched_claim_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'txn_date' => 'date',
            'amount_paise' => 'integer',
            'raw' => 'array',
        ];
    }

    public function upload(): BelongsTo
    {
        return $this->belongsTo(BankStatementUpload::class, 'bank_statement_upload_id');
    }

    public function matchedClaim(): BelongsTo
    {
        return $this->belongsTo(StaticUpaPaymentClaim::class, 'matched_claim_id');
    }
}
