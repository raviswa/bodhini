<?php

namespace App\Services\Finance;

use Carbon\CarbonInterface;

/**
 * Indian academy financial year: 1 April through 31 March.
 */
class AcademyFinancialYear
{
    public function startYearFor(CarbonInterface $date): int
    {
        $year = (int) $date->year;

        if ($date->month < 4) {
            return $year - 1;
        }

        return $year;
    }

    public function labelFor(CarbonInterface $date): string
    {
        $start = $this->startYearFor($date);

        return sprintf('%d-%02d', $start, ($start + 1) % 100);
    }
}
