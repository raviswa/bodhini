<?php

namespace App\Services\IdCard;

use App\Enums\IdCardOrientation;
use App\Models\IdCardTemplate;
use App\Models\IdCredential;
use App\Services\Print\PrintService;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * Render CR80 ID cards (single or sheet) via Dompdf.
 *
 * CR80: 85.6mm × 54mm. Dompdf paper sizes are in points (1mm ≈ 2.83465pt).
 */
class IdCardPdfPrinter
{
    private const MM_TO_PT = 2.83465;

    public function __construct(
        private IdCardFaceBuilder $faces,
        private IdCardDesignCatalog $designs,
    ) {}

    /**
     * @param  list<array{credential: IdCredential, token?: string}>  $items
     */
    public function download(IdCardTemplate $template, array $items, string $filename = 'id-cards'): Response
    {
        if ($items === []) {
            throw new InvalidArgumentException('Choose at least one card to print.');
        }

        $design = $this->designs->get($template->design_key);
        $faces = [];

        foreach ($items as $item) {
            $faces[] = $this->faces->build(
                $item['credential'],
                $template,
                isset($item['token']) ? ['token' => $item['token']] : null,
            );
        }

        $paper = $this->cr80Paper($design['orientation']);

        return PrintService::download(
            'prints.id-cards.sheet',
            [
                'faces' => $faces,
                'orientation' => $design['orientation']->value,
            ],
            $filename,
            [
                'paper' => $paper,
                'orientation' => $design['orientation']->value,
                'title' => $filename,
            ],
        );
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    public function cr80Paper(IdCardOrientation $orientation): array
    {
        $width = 85.6 * self::MM_TO_PT;
        $height = 54.0 * self::MM_TO_PT;

        if ($orientation === IdCardOrientation::Portrait) {
            return [0, 0, $height, $width];
        }

        return [0, 0, $width, $height];
    }
}
