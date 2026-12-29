<?php

namespace App\Models;

use App\Enums\OfficialDocumentRequestStatus;
use App\Enums\OfficialDocumentTemplate;
use App\Traits\InSchool;
use Database\Factories\OfficialDocumentRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A certificate or letter a member of staff or a family asked the school for.
 *
 * @property int $id
 * @property int $school_id
 * @property int $subject_user_id
 * @property int|null $student_record_id
 * @property int $requested_by
 * @property OfficialDocumentTemplate $template
 * @property string|null $purpose
 * @property OfficialDocumentRequestStatus $status
 * @property string|null $response
 * @property string|null $reference
 * @property string|null $sent_to
 * @property Carbon|null $handled_at
 */
class OfficialDocumentRequest extends Model
{
    /** @use HasFactory<OfficialDocumentRequestFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'school_id',
        'subject_user_id',
        'student_record_id',
        'requested_by',
        'template',
        'purpose',
        'status',
        'response',
        'reference',
        'sent_to',
        'handled_by',
        'handled_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => OfficialDocumentRequestStatus::Pending->value,
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'template' => OfficialDocumentTemplate::class,
        'status' => OfficialDocumentRequestStatus::class,
        'handled_at' => 'datetime',
    ];

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', OfficialDocumentRequestStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === OfficialDocumentRequestStatus::Pending;
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * The person the document is about.
     *
     * @return BelongsTo<User, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id')->withTrashed();
    }

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }
}
