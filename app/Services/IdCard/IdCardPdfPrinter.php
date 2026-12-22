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
    ) {}

    /**
     * @param  list<array{credential: IdCredential, token?: string}>  $items
     */
    public function download(IdCardTemplate $template, array $items, string $filename = 'id-cards'): Response
    {
        if ($items === []) {
            throw new InvalidArgumentException('Choose at least one card to print.');
        }

        $faces = [];

        foreach ($items as $item) {
            $token = $item['token'] ?? $item['credential']->printableToken();
            $faces[] = $this->faces->build(
                $item['credential'],
                $template,
                is_string($token) && $token !== '' ? ['token' => $token] : null,
            );
        }

        $paper = $this->cr80Paper($template->orientation);

        return PrintService::download(
            'prints.id-cards.sheet',
            [
                'faces' => $faces,
                'orientation' => $template->orientation->value,
            ],
            $filename,
            [
                'paper' => $paper,
                'orientation' => $template->orientation->value,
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
