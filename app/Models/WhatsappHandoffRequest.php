<?php

namespace App\Models;

use App\Enums\WhatsappHandoffStatus;
use App\Traits\InSchool;
use Database\Factories\WhatsappHandoffRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A guardian asked on WhatsApp to talk to a person at the campus.
 *
 * @property int $id
 * @property int $school_id
 * @property int $organization_id
 * @property string $guardian_phone
 * @property int|null $student_record_id
 * @property string|null $reason
 * @property string|null $autom8_session_id
 * @property string $external_event_id
 * @property WhatsappHandoffStatus $status
 * @property string|null $staff_reply
 * @property int|null $answered_by
 * @property Carbon|null $answered_at
 */
class WhatsappHandoffRequest extends Model
{
    /** @use HasFactory<WhatsappHandoffRequestFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'school_id',
        'organization_id',
        'guardian_phone',
        'student_record_id',
        'reason',
        'autom8_session_id',
        'external_event_id',
        'status',
        'staff_reply',
        'answered_by',
        'answered_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'open',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WhatsappHandoffStatus::class,
            'answered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }
}
