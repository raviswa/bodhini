<?php

namespace App\Models;

use App\Enums\ProgramType;
use App\Traits\InSchool;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something the school runs beside its lessons.
 *
 * @property ProgramType $type
 */
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'school_id',
        'name',
        'type',
        'description',
        'is_active',
    ];

    /**
     * The default values for a new programme.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => ProgramType::Enrichment->value,
        'is_active' => true,
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'type' => ProgramType::class,
        'is_active' => 'boolean',
    ];

    /**
     * Limit the query to the programmes still running.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get who takes part.
     *
     * @return HasMany<ProgramParticipation, $this>
     */
    public function participations(): HasMany
    {
        return $this->hasMany(ProgramParticipation::class)->orderBy('id');
    }

    /**
     * Named intakes / schedule groups inside this programme.
     *
     * @return HasMany<ProgramBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(ProgramBatch::class)->orderBy('name');
    }

    /**
     * Weekly time windows used to resolve attendance scans.
     *
     * @return HasMany<ProgramSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ProgramSession::class)->orderBy('starts_at');
    }

    /**
     * Fee templates that bill places in this programme.
     *
     * @return HasMany<ProgramFeeTemplate, $this>
     */
    public function feeTemplates(): HasMany
    {
        return $this->hasMany(ProgramFeeTemplate::class)->orderBy('name');
    }

    public function isDayProgrammeAttendance(): bool
    {
        return $this->type->isDayProgrammeAttendance();
    }

    public function isCoreAttendance(): bool
    {
        return $this->isDayProgrammeAttendance();
    }
}
