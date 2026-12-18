<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankStatementUpload extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'period_start',
        'period_end',
        'file_path',
        'original_name',
        'uploaded_by',
        'status',
        'line_count',
        'matched_count',
        'matched_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'uploaded',
        'line_count' => 0,
        'matched_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'line_count' => 'integer',
            'matched_count' => 'integer',
            'matched_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BankStatementLine::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
