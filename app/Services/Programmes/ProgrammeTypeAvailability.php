<?php

namespace App\Services\Programmes;

use App\Enums\Feature;
use App\Enums\ProgramType;
use App\Models\School;
use App\Services\Feature\FeatureManager;

/**
 * Which programme kinds a campus may create and show.
 */
class ProgrammeTypeAvailability
{
    public function __construct(private FeatureManager $features) {}

    /**
     * @return list<ProgramType>
     */
    public function enabledTypes(School|int|null $school = null): array
    {
        $configured = $this->features->config(Feature::Programmes, 'enabled_types', null, $school);

        if (!is_array($configured) || $configured === []) {
            return ProgramType::cases();
        }

        $types = [];

        foreach ($configured as $value) {
            $type = is_string($value) ? ProgramType::tryFrom($value) : null;

            if ($type !== null) {
                $types[] = $type;
            }
        }

        return $types === [] ? ProgramType::cases() : array_values($types);
    }

    public function allows(ProgramType $type, School|int|null $school = null): bool
    {
        return in_array($type, $this->enabledTypes($school), true);
    }

    public function dayProgrammesVisible(School|int|null $school = null): bool
    {
        foreach (ProgramType::dayProgrammeAttendanceTypes() as $type) {
            if ($this->allows($type, $school)) {
                return true;
            }
        }

        return false;
    }

    public function enrichmentProgrammesVisible(School|int|null $school = null): bool
    {
        foreach (ProgramType::enrichmentAttendanceTypes() as $type) {
            if ($this->allows($type, $school)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $typeValues
     * @return array{enabled_types: list<string>}
     */
    public function configFromValues(array $typeValues): array
    {
        $valid = [];

        foreach ($typeValues as $value) {
            if (ProgramType::tryFrom($value) !== null) {
                $valid[] = $value;
            }
        }

        return ['enabled_types' => array_values(array_unique($valid))];
    }
}
