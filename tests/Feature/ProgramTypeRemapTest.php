<?php

namespace Tests\Feature;

use App\Enums\ProgramType;
use App\Models\Program;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProgramTypeRemapTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_academy_program_types_are_the_only_cases(): void
    {
        $this->assertSame(
            ['preschool', 'daycare', 'enrichment', 'tuition'],
            ProgramType::values(),
        );
        $this->assertTrue(ProgramType::Preschool->isDayProgrammeAttendance());
        $this->assertTrue(ProgramType::Daycare->isDayProgrammeAttendance());
        $this->assertFalse(ProgramType::Enrichment->isDayProgrammeAttendance());
        $this->assertFalse(ProgramType::Tuition->isDayProgrammeAttendance());
    }

    public function test_legacy_program_type_values_map_onto_academy_kinds(): void
    {
        $schoolId = $this->workingSchool()->id;

        DB::table('programs')->insert([
            [
                'school_id' => $schoolId,
                'name' => 'Legacy core',
                'type' => 'core',
                'description' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'name' => 'Legacy club',
                'type' => 'club',
                'description' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $migration = require database_path('migrations/2026_12_14_110000_remap_program_types_to_academy_kinds.php');
        $migration->up();

        $this->assertSame(ProgramType::Preschool, Program::query()->where('name', 'Legacy core')->sole()->type);
        $this->assertSame(ProgramType::Enrichment, Program::query()->where('name', 'Legacy club')->sole()->type);
    }
}
