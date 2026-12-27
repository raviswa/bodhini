<?php

namespace App\Services\PublicSchool;

use App\Enums\AcademicStructureStatus;
use App\Enums\PortalArea;
use App\Models\AcademicLevel;
use App\Models\Program;
use App\Models\School;
use App\Services\Portal\PortalAccess;

/**
 * Classes, programmes, and family pages a campus currently offers.
 */
class PublicSchoolCatalog
{
    public function __construct(private PortalAccess $portal) {}

    /**
     * @return list<array{id: int, name: string}>
     */
    public function classes(School $school): array
    {
        return AcademicLevel::query()
            ->where('school_id', $school->id)
            ->where('status', AcademicStructureStatus::Active)
            ->where('is_group', false)
            ->orderBy('position')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (AcademicLevel $level): array => [
                'id' => $level->id,
                'name' => $level->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, type: string}>
     */
    public function programmes(School $school): array
    {
        return Program::query()
            ->where('school_id', $school->id)
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'type'])
            ->map(fn (Program $program): array => [
                'id' => $program->id,
                'name' => $program->name,
                'type' => $program->type->value,
            ])
            ->values()
            ->all();
    }

    /**
     * Family pages the preschool has opened for enrolled parents.
     *
     * @return list<array{key: string, label: string, href: string}>
     */
    public function parentForms(School $school): array
    {
        return collect(PortalArea::cases())
            ->filter(fn (PortalArea $area): bool => $this->portal->areaIsOpen($area, $school->id))
            ->map(fn (PortalArea $area): array => [
                'key' => $area->value,
                'label' => $area->label(),
                'href' => route('parent.app').'#'.$area->value,
            ])
            ->values()
            ->all();
    }

    /**
     * Public Bodhini form URLs for one campus.
     *
     * @return array{landing: string, enquiry: string, admission: string, parent: string, fees: string}|null
     */
    public function formUrls(?School $school): ?array
    {
        if ($school === null || !filled($school->public_id)) {
            return null;
        }

        return [
            'landing' => route('public-school.landing', $school->public_id),
            'enquiry' => route('public-school.enquiry', $school->public_id),
            'admission' => route('public-school.admission', $school->public_id),
            'parent' => route('public-school.parent', $school->public_id),
            'fees' => route('public-school.fees', $school->public_id),
        ];
    }
}
