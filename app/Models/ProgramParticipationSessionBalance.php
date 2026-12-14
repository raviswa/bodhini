<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramParticipationSessionBalance extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'program_participation_id',
        'program_fee_template_id',
        'sessions_remaining',
        'sessions_purchased',
        'purchased_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sessions_remaining' => 'integer',
            'sessions_purchased' => 'integer',
            'purchased_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProgramParticipation, $this>
     */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(ProgramParticipation::class, 'program_participation_id');
    }

    /**
     * @return BelongsTo<ProgramFeeTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ProgramFeeTemplate::class, 'program_fee_template_id');
    }
}
