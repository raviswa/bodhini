<?php

namespace App\Models;

use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Traits\InSchool;
use Carbon\CarbonInterface;
use Database\Factories\AdmissionEnquiryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property AdmissionEnquiryStatus $status
 * @property AdmissionEnquirySource $source
 * @property CarbonInterface|null $visit_at
 */
class AdmissionEnquiry extends Model
{
    /** @use HasFactory<AdmissionEnquiryFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'organization_id',
        'school_id',
        'academic_year_id',
        'program_id',
        'academic_cycle_section_id',
        'status',
        'source',
        'contact_name',
        'contact_phone',
        'contact_email',
        'child_name',
        'notes',
        'follow_up_at',
        'visit_at',
        'external_lead_id',
        'assigned_to',
        'created_by',
        'converted_user_id',
        'lost_reason',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => AdmissionEnquiryStatus::Enquiry->value,
        'source' => AdmissionEnquirySource::Other->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AdmissionEnquiryStatus::class,
            'source' => AdmissionEnquirySource::class,
            'follow_up_at' => 'datetime',
            'visit_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            AdmissionEnquiryStatus::Admitted->value,
            AdmissionEnquiryStatus::Lost->value,
        ]);
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }
}
