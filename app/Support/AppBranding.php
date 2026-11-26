<?php

namespace App\Support;

/**
 * White-label appearance for the shared Expo app (and optional store builds).
 *
 * @phpstan-type BrandingArray array{
 *     display_name: ?string,
 *     logo_path: ?string,
 *     primary_color: ?string,
 *     secondary_color: ?string,
 *     store_build: bool
 * }
 */
readonly class AppBranding
{
    public function __construct(
        public ?string $displayName,
        public ?string $logoPath,
        public ?string $primaryColor,
        public ?string $secondaryColor,
        public bool $storeBuild,
    ) {}

    /**
     * @param  array<string, mixed>|null  $value
     */
    public static function fromArray(?array $value, ?string $fallbackDisplayName = null): self
    {
        $value ??= [];

        return new self(
            displayName: isset($value['display_name']) && filled($value['display_name'])
                ? (string) $value['display_name']
                : $fallbackDisplayName,
            logoPath: isset($value['logo_path']) && filled($value['logo_path'])
                ? (string) $value['logo_path']
                : null,
            primaryColor: isset($value['primary_color']) && filled($value['primary_color'])
                ? (string) $value['primary_color']
                : null,
            secondaryColor: isset($value['secondary_color']) && filled($value['secondary_color'])
                ? (string) $value['secondary_color']
                : null,
            storeBuild: (bool) ($value['store_build'] ?? false),
        );
    }

    /**
     * @return BrandingArray
     */
    public function toArray(): array
    {
        return [
            'display_name' => $this->displayName,
            'logo_path' => $this->logoPath,
            'primary_color' => $this->primaryColor,
            'secondary_color' => $this->secondaryColor,
            'store_build' => $this->storeBuild,
        ];
    }

    /**
     * @return BrandingArray
     */
    public static function defaults(?string $displayName = null): array
    {
        return (new self($displayName, null, null, null, false))->toArray();
    }
}
