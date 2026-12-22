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
     *     motif: string,
     *     motif_label: string,
     *     orientation: IdCardOrientation,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string}
     * }>
     */
    public function all(): array
    {
        $families = [
            ['campus', 'Campus', '#1D4ED8', '#F5D76E', '#1E3A8A', '#1E3A8A', '#FFFFFF', 'campus', 'Corner pattern'],
            ['coral', 'Coral', '#C45C26', '#F4E6D8', '#C45C26', '#1F2937', '#FFFFFF', 'ribbon', 'Ribbon'],
            ['teal', 'Teal', '#0F766E', '#CCFBF1', '#0F766E', '#134E4A', '#FFFFFF', 'a-frame', 'A shape'],
            ['indigo', 'Indigo', '#3730A3', '#E0E7FF', '#3730A3', '#1E1B4B', '#FFFFFF', 'vee', 'V shape'],
            ['forest', 'Forest', '#166534', '#DCFCE7', '#166534', '#14532D', '#FFFFFF', 'twin-ribbon', 'Twin ribbons'],
            ['slate', 'Slate', '#334155', '#F1F5F9', '#334155', '#0F172A', '#FFFFFF', 'diamond', 'Diamonds'],
            ['sun', 'Sun', '#B45309', '#FEF3C7', '#B45309', '#78350F', '#FFFFFF', 'sunburst', 'Sunburst'],
            ['blobs', 'Corner shapes', '#0F4C5C', '#C5D94A', '#E8772E', '#12343C', '#FFFFFF', 'blobs', 'Corner shapes'],
            ['wave', 'Wave bands', '#E85D04', '#F4A261', '#1D4E89', '#1F2937', '#FFFFFF', 'wave', 'Wave bands'],
            ['split', 'Split colour', '#F97316', '#0F3D4C', '#14B8A6', '#FFFFFF', '#0F3D4C', 'split', 'Split colour'],
            ['slash', 'Slash band', '#1B2A4A', '#E23B3B', '#F8FAFC', '#FFFFFF', '#1B2A4A', 'slash', 'Slash band'],
            ['band', 'Preschool bands', '#E07A2F', '#F6E7D8', '#9A4A12', '#3F2A1D', '#FFFFFF', 'band', 'Preschool bands'],
            ['panel', 'Info panels', '#1F6F6A', '#F5C518', '#E8F4F3', '#F8FAFC', '#1F6F6A', 'panel', 'Info panels'],
            ['ledger', 'Field ledger', '#0F6E6B', '#E8B86D', '#7A1F3D', '#1F2937', '#FFFFFF', 'ledger', 'Field ledger'],
            ['curve', 'Curve header', '#1B2A4A', '#3D9B4A', '#E8F5E9', '#1F2937', '#FFFFFF', 'curve', 'Curve header'],
            ['crest', 'Crest header', '#1E3A5F', '#E0B43A', '#F8FAFC', '#1E3A5F', '#FFFFFF', 'crest', 'Crest header'],
            ['chevron', 'Chevron header', '#1B2A4A', '#C41E3A', '#F8FAFC', '#1F2937', '#FFFFFF', 'chevron', 'Chevron header'],
        ];

        $designs = [];

        foreach ($families as [$family, $name, $primary, $secondary, $accent, $text, $background, $motif, $motifLabel]) {
            foreach ([IdCardOrientation::Landscape, IdCardOrientation::Portrait] as $orientation) {
                $designs[] = $this->design(
                    $orientation->value.'-'.$family,
                    $name,
                    in_array($family, ['campus', 'coral', 'teal', 'indigo', 'forest', 'slate', 'sun'], true) ? 'classic' : $family,
                    $motif,
                    $motifLabel,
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
     *     motif: string,
     *     motif_label: string,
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
     *     motif: string,
     *     motif_label: string,
     *     orientation: IdCardOrientation,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string}
     * }
     */
    private function design(
        string $key,
        string $name,
        string $layout,
        string $motif,
        string $motifLabel,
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
            'motif' => $motif,
            'motif_label' => $motifLabel,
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
