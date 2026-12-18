<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpiUnmatchedPayment extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'provider',
        'provider_event_id',
        'provider_txn_id',
        'provider_qr_ref',
        'event_type',
        'payload',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'provider' => 'razorpay',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
