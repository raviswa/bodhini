<?php

namespace App\Models;

use App\Enums\ImportStatus;
use App\Services\Import\ImportRegistry;
use App\Services\Import\SchoolOnboardingSheets;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One file the school imported, and what it did.
 *
 * @property ImportStatus $status
 */
class ImportBatch extends Model
{
    use HasFactory;
    use InSchool;

    protected $fillable = [
        'school_id',
        'parent_batch_id',
        'type',
        'status',
        'source_name',
        'row_count',
        'valid_count',
        'invalid_count',
        'applied_count',
        'applied_at',
        'created_by',
    ];

    /**
     * The default values for a new import.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ImportStatus::Draft->value,
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => ImportStatus::class,
        'applied_at' => 'datetime',
        'row_count' => 'integer',
        'valid_count' => 'integer',
        'invalid_count' => 'integer',
        'applied_count' => 'integer',
    ];

    /**
     * Get the rows read from the file.
     *
     * @return HasMany<ImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class)->orderBy('line_number');
    }

    /**
     * Get the workbook this sheet belongs to, when it is a child batch.
     *
     * @return BelongsTo<ImportBatch, $this>
     */
    public function parentBatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_batch_id');
    }

    /**
     * Get the sheet batches staged under a workbook import.
     *
     * @return HasMany<ImportBatch, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_batch_id')->orderBy('id');
    }

    /**
     * Get the person who started the import.
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the name of what the file holds, as people read it.
     */
    public function typeTitle(): string
    {
        $registry = app(ImportRegistry::class);
        $titles = $registry->all();

        if (isset($titles[$this->type])) {
            return $titles[$this->type];
        }

        try {
            return $registry->get($this->type)->title();
        } catch (\Throwable) {
            return ucfirst(str_replace('_', ' ', $this->type));
        }
    }

    public function isWorkbook(): bool
    {
        return $this->type === SchoolOnboardingSheets::WORKBOOK_TYPE;
    }
}
