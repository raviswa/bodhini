<?php

namespace App\Models;

use App\Traits\InSchool;
use Database\Factories\ProgramBatchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named intake or schedule group inside a programme (e.g. Mon–Fri morning).
 */
class ProgramBatch extends Model
{
    /** @use HasFactory<ProgramBatchFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'school_id',
        'program_id',
        'name',
        'capacity',
        'is_active',
        'starts_on',
        'ends_on',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return HasMany<ProgramParticipation, $this>
     */
    public function participations(): HasMany
    {
        return $this->hasMany(ProgramParticipation::class)->orderBy('id');
    }

    /**
     * @return HasMany<ProgramSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ProgramSession::class)->orderBy('starts_at');
    }

    /**
     * @return HasMany<ProgramBatchWaitlistEntry, $this>
     */
    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(ProgramBatchWaitlistEntry::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<ProgramBatchInstructor, $this>
     */
    public function instructors(): HasMany
    {
        return $this->hasMany(ProgramBatchInstructor::class)->orderBy('id');
    }
}
