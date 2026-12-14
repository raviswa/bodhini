<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

/**
 * Fee engine reads closed visit pairs for one programme participation on a day.
 */
interface HoursStayedReader
{
    /**
     * @return array{
     *     total_minutes: int,
     *     pairs: list<array{in: string, out: string|null}>,
     *     incomplete: bool,
     *     programme_scope_key: string,
     * }
     */
    public function forProgram(
        int $organizationId,
        int $schoolId,
        int $studentRecordId,
        int $programId,
        CarbonInterface $day,
    ): array;
}
