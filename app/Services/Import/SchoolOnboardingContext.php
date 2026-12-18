<?php

namespace App\Services\Import;

use App\Models\AcademicYear;

/**
 * Holds the academic year created during a school onboarding apply.
 */
class SchoolOnboardingContext
{
    public ?AcademicYear $academicYear = null;

    public function forget(): void
    {
        $this->academicYear = null;
    }
}
