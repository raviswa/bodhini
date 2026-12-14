<?php

namespace App\Models;

use App\Enums\ProgramBatchInstructorRole;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Staff (including visiting instructors) assigned to a programme batch.
 *
 * @property ProgramBatchInstructorRole $role
 */
class ProgramBatchInstructor extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'program_batch_id',
        'user_id',
        'role',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => ProgramBatchInstructorRole::Lead->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => ProgramBatchInstructorRole::class,
        ];
    }

    /**
     * @return BelongsTo<ProgramBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProgramBatch::class, 'program_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
