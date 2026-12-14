<?php

namespace App\Models;

use App\Enums\IdCardOrientation;
use App\Traits\InSchool;
use Database\Factories\IdCardTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Campus card face: packed design key plus colour overrides.
 *
 * @property array{primary?: string, secondary?: string, accent?: string, text?: string, background?: string}|null $colours
 * @property IdCardOrientation $orientation
 */
class IdCardTemplate extends Model
{
    /** @use HasFactory<IdCardTemplateFactory> */
    use HasFactory;

    use InSchool;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'school_id',
        'design_key',
        'orientation',
        'name',
        'is_default',
        'colours',
        'show_blood_group',
        'show_admission_number',
        'show_role_or_programme',
        'back_phone',
        'back_text',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'orientation' => IdCardOrientation::class,
            'is_default' => 'boolean',
            'colours' => 'array',
            'show_blood_group' => 'boolean',
            'show_admission_number' => 'boolean',
            'show_role_or_programme' => 'boolean',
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
