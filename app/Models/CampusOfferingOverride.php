<?php

namespace App\Models;

use App\Enums\Offering;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusOfferingOverride extends Model
{
    use InSchool;

    /** @var list<string> */
    protected $fillable = [
        'school_id',
        'offering',
        'enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offering' => Offering::class,
            'enabled' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
