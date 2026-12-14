<?php

namespace App\Services\Finance;

use App\Models\ProgramFeeTemplate;

/**
 * Billable extended minutes from attendance hours stayed.
 */
class HourlyExtendedFeeCalculator
{
    /**
     * @param  array{total_minutes: int, incomplete: bool}  $hoursStayed
     */
    public function billableMinutes(ProgramFeeTemplate $template, array $hoursStayed): int
    {
        if ($hoursStayed['incomplete'] ?? false) {
            return 0;
        }

        $included = (int) ($template->included_minutes_per_day ?? 0);
        $grace = (int) $template->grace_minutes;
        $over = max(0, (int) $hoursStayed['total_minutes'] - $included - $grace);

        return $over;
    }

    /**
     * @param  array{total_minutes: int, incomplete: bool}  $hoursStayed
     */
    public function amountPaise(ProgramFeeTemplate $template, array $hoursStayed): int
    {
        $minutes = $this->billableMinutes($template, $hoursStayed);
        $rate = (int) ($template->hourly_rate_paise ?? 0);

        if ($minutes === 0 || $rate === 0) {
            return 0;
        }

        return (int) round($minutes * ($rate / 60));
    }
}
