<?php

namespace App\Services\IdCard;

use App\Enums\IdCardOrientation;
use InvalidArgumentException;

/**
 * Packed ID card designs: landscape + portrait pairs with default colours.
 *
 * Schools pick a design_key and may override colours. Each key names a layout;
 * printed text always comes from the campus, child, and guardian records.
 */
class IdCardDesignCatalog
{
    /**
     * @return list<array{
     *     key: string,
     *     name: string,
     *     layout: string,
     *     orientation: IdCardOrientation,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string}
     * }>
     */
    public function all(): array
    {
        $families = [
            ['campus', 'Campus', '#1D4ED8', '#F5D76E', '#1E3A8A', '#1E3A8A', '#FFFFFF'],
            ['coral', 'Coral', '#C45C26', '#F4E6D8', '#C45C26', '#1F2937', '#FFFFFF'],
            ['teal', 'Teal', '#0F766E', '#CCFBF1', '#0F766E', '#134E4A', '#FFFFFF'],
            ['indigo', 'Indigo', '#3730A3', '#E0E7FF', '#3730A3', '#1E1B4B', '#FFFFFF'],
            ['forest', 'Forest', '#166534', '#DCFCE7', '#166534', '#14532D', '#FFFFFF'],
            ['slate', 'Slate', '#334155', '#F1F5F9', '#334155', '#0F172A', '#FFFFFF'],
            ['sun', 'Sun', '#B45309', '#FEF3C7', '#B45309', '#78350F', '#FFFFFF'],
            ['blobs', 'Corner shapes', '#0F4C5C', '#C5D94A', '#E8772E', '#12343C', '#FFFFFF'],
            ['wave', 'Wave bands', '#E85D04', '#F4A261', '#1D4E89', '#1F2937', '#FFFFFF'],
            ['split', 'Split colour', '#F97316', '#0F3D4C', '#14B8A6', '#FFFFFF', '#0F3D4C'],
            ['slash', 'Slash band', '#1B2A4A', '#E23B3B', '#F8FAFC', '#FFFFFF', '#1B2A4A'],
            ['band', 'Preschool bands', '#E07A2F', '#F6E7D8', '#9A4A12', '#3F2A1D', '#FFFFFF'],
            ['panel', 'Info panels', '#1F6F6A', '#F5C518', '#E8F4F3', '#F8FAFC', '#1F6F6A'],
            ['ledger', 'Field ledger', '#0F6E6B', '#E8B86D', '#7A1F3D', '#1F2937', '#FFFFFF'],
            ['curve', 'Curve header', '#1B2A4A', '#3D9B4A', '#E8F5E9', '#1F2937', '#FFFFFF'],
            ['crest', 'Crest header', '#1E3A5F', '#E0B43A', '#F8FAFC', '#1E3A5F', '#FFFFFF'],
            ['chevron', 'Chevron header', '#1B2A4A', '#C41E3A', '#F8FAFC', '#1F2937', '#FFFFFF'],
        ];

        $designs = [];

        foreach ($families as [$layout, $name, $primary, $secondary, $accent, $text, $background]) {
            foreach ([IdCardOrientation::Landscape, IdCardOrientation::Portrait] as $orientation) {
                $designs[] = $this->design(
                    $orientation->value.'-'.$layout,
                    $name,
                    in_array($layout, ['campus', 'coral', 'teal', 'indigo', 'forest', 'slate', 'sun'], true) ? 'classic' : $layout,
                    $orientation,
                    $primary,
                    $secondary,
                    $accent,
                    $text,
                    $background,
                );
            }
        }

        return $designs;
    }

    /**
     * @return array{
     *     key: string,
     *     name: string,
     *     layout: string,
     *     orientation: IdCardOrientation,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string}
     * }
     */
    public function get(string $key): array
    {
        foreach ($this->all() as $design) {
            if ($design['key'] === $key) {
                return $design;
            }
        }

        throw new InvalidArgumentException("Unknown ID card design [{$key}].");
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(fn (array $design): string => $design['key'], $this->all());
    }

    /**
     * @return list<string>
     */
    public function layouts(): array
    {
        return array_values(array_unique(array_map(
            fn (array $design): string => $design['layout'],
            $this->all(),
        )));
    }

    /**
     * @return array{
     *     key: string,
     *     name: string,
     *     layout: string,
     *     orientation: IdCardOrientation,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string}
     * }
     */
    private function design(
        string $key,
        string $name,
        string $layout,
        IdCardOrientation $orientation,
        string $primary,
        string $secondary,
        string $accent,
        string $text,
        string $background,
    ): array {
        return [
            'key' => $key,
            'name' => $name,
            'layout' => $layout,
            'orientation' => $orientation,
            'colours' => [
                'primary' => $primary,
                'secondary' => $secondary,
                'accent' => $accent,
                'text' => $text,
                'background' => $background,
            ],
        ];
    }
}
