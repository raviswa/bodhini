<?php

namespace App\Models;

use App\Enums\OperatingEntityStatus;
use App\Enums\SubscriptionPayer;
use App\Traits\InOrganization;
use Database\Factories\OperatingEntityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class OperatingEntity extends Model
{
    /** @use HasFactory<OperatingEntityFactory> */
    use HasFactory;
    use InOrganization;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'name',
        'code',
        'gstin',
        'timezone',
        'subscription_payer',
        'status',
        'bank_meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subscription_payer' => SubscriptionPayer::class,
            'status' => OperatingEntityStatus::class,
            'bank_meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OperatingEntity $entity): void {
            $entity->timezone ??= 'Asia/Kolkata';
            $entity->subscription_payer ??= SubscriptionPayer::Brand;
            $entity->status ??= OperatingEntityStatus::Active;
            $entity->code ??= static::uniqueCodeFor(
                (int) $entity->organization_id,
                $entity->name,
            );
        });
    }

    public static function uniqueCodeFor(int $organizationId, ?string $name = null): string
    {
        $base = 'OE-'.Str::upper(Str::substr(Str::slug((string) $name, ''), 0, 8));
        if ($base === 'OE-') {
            $base = 'OE-'.Str::upper(Str::random(6));
        }

        $code = $base;
        $suffix = 2;

        while (static::query()
            ->where('organization_id', $organizationId)
            ->where('code', $code)
            ->exists()) {
            $code = $base.'-'.$suffix;
            $suffix++;
        }

        return $code;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return HasMany<School, $this>
     */
    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    public function isActive(): bool
    {
        return $this->status === OperatingEntityStatus::Active;
    }
}
