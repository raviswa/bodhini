<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolStatementNudgeState extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'week_starting',
        'last_nudged_at',
        'nudge_count',
        'cleared_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'nudge_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week_starting' => 'date',
            'last_nudged_at' => 'datetime',
            'nudge_count' => 'integer',
            'cleared_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
