<?php

namespace App\Services\IdCard;

use App\Enums\IdCardOrientation;
use InvalidArgumentException;

/**
 * Packed ID card designs: 6 landscape + 6 portrait with default colours.
 *
 * Schools pick a design_key and may override colours; layout HTML is fixed.
 */
class IdCardDesignCatalog
{
    /**
     * @return list<array{
     *     key: string,
     *     name: string,
     *     orientation: IdCardOrientation,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string}
     * }>
     */
    public function all(): array
    {
        return [
            $this->design('landscape-coral', 'Coral ribbon', IdCardOrientation::Landscape, '#C45C26', '#F4E6D8', '#1F2937'),
            $this->design('landscape-teal', 'Teal band', IdCardOrientation::Landscape, '#0F766E', '#CCFBF1', '#134E4A'),
            $this->design('landscape-indigo', 'Indigo block', IdCardOrientation::Landscape, '#3730A3', '#E0E7FF', '#1E1B4B'),
            $this->design('landscape-forest', 'Forest edge', IdCardOrientation::Landscape, '#166534', '#DCFCE7', '#14532D'),
            $this->design('landscape-slate', 'Slate bar', IdCardOrientation::Landscape, '#334155', '#F1F5F9', '#0F172A'),
            $this->design('landscape-sun', 'Sun stripe', IdCardOrientation::Landscape, '#B45309', '#FEF3C7', '#78350F'),
            $this->design('portrait-coral', 'Coral stack', IdCardOrientation::Portrait, '#C45C26', '#F4E6D8', '#1F2937'),
            $this->design('portrait-teal', 'Teal stack', IdCardOrientation::Portrait, '#0F766E', '#CCFBF1', '#134E4A'),
            $this->design('portrait-indigo', 'Indigo stack', IdCardOrientation::Portrait, '#3730A3', '#E0E7FF', '#1E1B4B'),
            $this->design('portrait-forest', 'Forest stack', IdCardOrientation::Portrait, '#166534', '#DCFCE7', '#14532D'),
            $this->design('portrait-slate', 'Slate stack', IdCardOrientation::Portrait, '#334155', '#F1F5F9', '#0F172A'),
            $this->design('portrait-sun', 'Sun stack', IdCardOrientation::Portrait, '#B45309', '#FEF3C7', '#78350F'),
        ];
    }

    /**
     * @return array{
     *     key: string,
     *     name: string,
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
     * @return array{
     *     key: string,
     *     name: string,
     *     orientation: IdCardOrientation,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string}
     * }
     */
    private function design(string $key, string $name, IdCardOrientation $orientation, string $primary, string $secondary, string $text): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'orientation' => $orientation,
            'colours' => [
                'primary' => $primary,
                'secondary' => $secondary,
                'accent' => $primary,
                'text' => $text,
                'background' => '#FFFFFF',
            ],
        ];
    }
}
