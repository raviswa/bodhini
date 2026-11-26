<?php

namespace App\Casts;

use App\Support\AppBranding;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<AppBranding, array<string, mixed>|AppBranding|null>
 */
class AppBrandingCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): AppBranding
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : null;
        }

        $fallback = isset($attributes['name']) ? (string) $attributes['name'] : null;

        return AppBranding::fromArray(is_array($value) ? $value : null, $fallback);
    }

    /**
     * Persist branding as JSON on the single app_branding column.
     *
     * Returning a plain array from set() makes Eloquent treat each key as its
     * own column (asymmetric cast). Encode here so display_name and friends
     * stay inside the JSON payload.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $payload = match (true) {
            $value instanceof AppBranding => $value->toArray(),
            is_array($value) => AppBranding::fromArray($value)->toArray(),
            default => null,
        };

        return $payload === null ? null : json_encode($payload);
    }
}
