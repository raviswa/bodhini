<?php

namespace Tests\Feature;

use App\Actions\Attendance\RecordProgramAttendance;
use App\Contracts\HoursStayedReader;
use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceEventType;
use App\Enums\Feature;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramType;
use App\Livewire\ProgramAttendanceRegister;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\ProgramSession;
use App\Models\StudentRecord;
use App\Services\Attendance\ProgrammeAttendanceResolver;
use App\Services\Attendance\ProgrammeScopeKey;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramAttendanceTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_child_in_one_programme_resolves_without_a_picker(): void
    {
        $school = $this->workingSchool();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $program = $this->program(ProgramType::Preschool, 'Morning preschool');
        $this->participate($student, $program);

        $resolved = app(ProgrammeAttendanceResolver::class)->resolve(
            $student->id,
            $school->id,
            now(),
        );

        $this->assertSame('resolved', $resolved['status']);
        $this->assertSame($program->id, $resolved['program']->id);
    }

    public function test_preschool_and_enrichment_produce_separate_attendance_days(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['take attendance', 'read attendance']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $preschool = $this->program(ProgramType::Preschool, 'Vidhya Preschool');
        $evening = $this->program(ProgramType::Enrichment, 'Evening dance');
        $this->participate($student, $preschool);
        $this->participate($student, $evening);

        ProgramSession::query()->create([
            'school_id' => $school->id,
            'program_id' => $preschool->id,
            'weekday' => null,
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'is_active' => true,
        ]);
        ProgramSession::query()->create([
            'school_id' => $school->id,
            'program_id' => $evening->id,
            'weekday' => null,
            'starts_at' => '16:00:00',
            'ends_at' => '18:00:00',
            'is_active' => true,
        ]);

        $morning = Carbon::parse('today 09:00');
        $late = Carbon::parse('today 17:00');

        $first = app(RecordProgramAttendance::class)->record(
            $student,
            $school,
            AttendanceEventType::CheckIn,
            recordedAt: $morning,
            actor: auth()->user(),
        );
        $second = app(RecordProgramAttendance::class)->record(
            $student,
            $school,
            AttendanceEventType::CheckIn,
            recordedAt: $late,
            actor: auth()->user(),
        );

        $this->assertArrayHasKey('event', $first);
        $this->assertArrayHasKey('event', $second);
        $preschoolPlace = ProgramParticipation::query()->where('program_id', $preschool->id)->where('student_record_id', $student->id)->firstOrFail();
        $eveningPlace = ProgramParticipation::query()->where('program_id', $evening->id)->where('student_record_id', $student->id)->firstOrFail();
        $this->assertSame(ProgrammeScopeKey::forParticipation($preschoolPlace->program_batch_id, $preschool->id), $first['event']->programme_scope_key);
        $this->assertSame(ProgrammeScopeKey::forParticipation($eveningPlace->program_batch_id, $evening->id), $second['event']->programme_scope_key);
        $this->assertNotSame($first['day']->id, $second['day']->id);
        $this->assertSame($morning->toDateString(), $first['day']->attended_on->toDateString());
        $this->assertSame($late->toDateString(), $second['day']->attended_on->toDateString());
        $this->assertDatabaseCount('attendance_days', 2);
    }

    public function test_overlapping_windows_refuse_with_candidates(): void
    {
        $school = $this->workingSchool();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $a = $this->program(ProgramType::Preschool, 'Core A');
        $b = $this->program(ProgramType::Enrichment, 'Club B');
        $this->participate($student, $a);
        $this->participate($student, $b);

        foreach ([$a, $b] as $program) {
            ProgramSession::query()->create([
                'school_id' => $school->id,
                'program_id' => $program->id,
                'weekday' => null,
                'starts_at' => '08:00:00',
                'ends_at' => '18:00:00',
                'is_active' => true,
            ]);
        }

        $resolved = app(ProgrammeAttendanceResolver::class)->resolve(
            $student->id,
            $school->id,
            Carbon::parse('today 10:00'),
        );

        $this->assertSame('ambiguous', $resolved['status']);
        $this->assertCount(2, $resolved['candidates']);
    }

    public function test_explicit_program_id_resolves_when_ambiguous(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['take attendance']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $a = $this->program(ProgramType::Preschool, 'Core A');
        $b = $this->program(ProgramType::Enrichment, 'Club B');
        $this->participate($student, $a);
        $this->participate($student, $b);

        foreach ([$a, $b] as $program) {
            ProgramSession::query()->create([
                'school_id' => $school->id,
                'program_id' => $program->id,
                'weekday' => null,
                'starts_at' => '08:00:00',
                'ends_at' => '18:00:00',
                'is_active' => true,
            ]);
        }

        $result = app(RecordProgramAttendance::class)->record(
            $student,
            $school,
            AttendanceEventType::CheckIn,
            programId: $a->id,
            recordedAt: Carbon::parse('today 10:00'),
            actor: auth()->user(),
        );

        $this->assertArrayHasKey('day', $result);
        $this->assertSame($a->id, $result['day']->program_id);
        $this->assertSame(AttendanceDayStatus::StillOnPremises, $result['day']->status);
    }

    public function test_check_in_and_out_accumulate_minutes_for_hours_reader(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['take attendance']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $program = $this->program(ProgramType::Preschool, 'Daycare');
        $this->participate($student, $program);

        $record = app(RecordProgramAttendance::class);
        $record->record(
            $student,
            $school,
            AttendanceEventType::CheckIn,
            programId: $program->id,
            recordedAt: Carbon::parse('today 09:00'),
            actor: auth()->user(),
        );
        $record->record(
            $student,
            $school,
            AttendanceEventType::CheckOut,
            programId: $program->id,
            recordedAt: Carbon::parse('today 11:00'),
            actor: auth()->user(),
        );

        $hours = app(HoursStayedReader::class)->forProgram(
            (int) $school->organization_id,
            $school->id,
            $student->id,
            $program->id,
            Carbon::parse('today'),
        );

        $this->assertSame(120, $hours['total_minutes']);
        $this->assertFalse($hours['incomplete']);
        $this->assertCount(1, $hours['pairs']);
    }

    public function test_preschool_attendance_screen_lists_core_programmes_only(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['read attendance', 'take attendance']);

        $core = $this->program(ProgramType::Preschool, 'Morning Care');
        $this->program(ProgramType::Enrichment, 'Chess');

        $this->get(route('attendance.preschool'))
            ->assertOk()
            ->assertSee('Day programme attendance')
            ->assertSee('Morning Care')
            ->assertDontSee('Chess');

        Livewire::test(ProgramAttendanceRegister::class, ['family' => 'core'])
            ->assertSet('family', 'core')
            ->assertSee('Morning Care');

        $this->assertTrue($core->isCoreAttendance());
    }

    public function test_programmes_attendance_screen_lists_enrichment_only(): void
    {
        features()->enable(Feature::Attendance);
        $this->workingSchool();
        $this->authorized_user(['read attendance']);

        $this->program(ProgramType::Preschool, 'Morning Care');
        $this->program(ProgramType::Enrichment, 'Chess club');

        $this->get(route('attendance.programmes'))
            ->assertOk()
            ->assertSee('Programmes attendance')
            ->assertSee('Chess club')
            ->assertDontSee('Morning Care');
    }

    public function test_attendance_events_are_append_only(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['take attendance']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $program = $this->program(ProgramType::Preschool, 'Core');
        $this->participate($student, $program);

        $result = app(RecordProgramAttendance::class)->record(
            $student,
            $school,
            AttendanceEventType::CheckIn,
            programId: $program->id,
            actor: auth()->user(),
        );

        $this->expectException(\RuntimeException::class);
        $result['event']->update(['reason' => 'no']);
    }

    private function program(ProgramType $type, string $name): Program
    {
        $program = Program::query()->create([
            'school_id' => $this->workingSchool()->id,
            'name' => $name,
            'type' => $type,
            'is_active' => true,
        ]);

        app(\App\Actions\Cohort\SaveProgramBatch::class)->ensureDefault($program, auth()->user() ?? \App\Models\User::factory()->create());

        return $program->fresh(['batches']) ?? $program;
    }

    private function participate(StudentRecord $student, Program $program): ProgramParticipation
    {
        $batch = $program->batches()->first()
            ?? app(\App\Actions\Cohort\SaveProgramBatch::class)->ensureDefault($program, auth()->user() ?? \App\Models\User::factory()->create());

        return ProgramParticipation::query()->create([
            'school_id' => $student->school_id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'student_record_id' => $student->id,
            'status' => ParticipationStatus::Active,
        ]);
    }
}
