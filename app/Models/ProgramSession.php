<?php

namespace App\Models;

use App\Traits\InSchool;
use Carbon\CarbonInterface;
use Database\Factories\ProgramSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Weekly time window when a programme runs (minimal schedule stub).
 *
 * @property int|null $weekday 0=Sunday … 6=Saturday; null = every day
 */
class ProgramSession extends Model
{
    /** @use HasFactory<ProgramSessionFactory> */
    use HasFactory;

    use InSchool;

    /** @var list<string> */
    protected $fillable = [
        'school_id',
        'program_id',
        'program_batch_id',
        'facility_id',
        'weekday',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<ProgramBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProgramBatch::class, 'program_batch_id');
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function covers(CarbonInterface $at): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->weekday !== null && (int) $at->dayOfWeek !== $this->weekday) {
            return false;
        }

        $date = $at->toDateString();
        $start = Carbon::parse($date.' '.$this->startsAtString());
        $end = Carbon::parse($date.' '.$this->endsAtString());

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return $at->betweenIncluded($start, $end);
    }

    private function startsAtString(): string
    {
        return $this->timeString($this->starts_at);
    }

    private function endsAtString(): string
    {
        return $this->timeString($this->ends_at);
    }

    private function timeString(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('H:i:s');
        }

        return (string) $value;
    }
}
