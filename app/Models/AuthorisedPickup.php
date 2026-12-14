<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A person who may collect a child but is not a registered guardian account.
 */
class AuthorisedPickup extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'student_record_id',
        'name',
        'phone',
        'relationship',
        'notes',
    ];

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }
}
