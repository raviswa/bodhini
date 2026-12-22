<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Campus programme fee receipt layout for PDF and print.
 */
class FeeReceiptPrintSetting extends Model
{
    use InSchool;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'school_id',
        'document_title',
        'header_subtitle',
        'footer_text',
        'accent_color',
        'show_logo',
        'show_campus_address',
        'show_payment_reference',
        'show_gst_breakdown',
        'signature_label',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_logo' => 'boolean',
            'show_campus_address' => 'boolean',
            'show_payment_reference' => 'boolean',
            'show_gst_breakdown' => 'boolean',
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
}
