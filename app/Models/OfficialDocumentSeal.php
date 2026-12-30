<?php

namespace App\Models;

use App\Traits\InSchool;
use Database\Factories\OfficialDocumentSealFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The office seal a school may put on its certificates and letters.
 *
 * The image is a data URI kept in the database, so it has no public address.
 *
 * @property int $id
 * @property int $school_id
 * @property string $image
 */
class OfficialDocumentSeal extends Model
{
    /** @use HasFactory<OfficialDocumentSealFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'school_id',
        'image',
    ];

    protected $hidden = [
        'image',
    ];

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
