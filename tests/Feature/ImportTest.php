<?php

namespace Tests\Feature;

use App\Actions\Enrollment\ChangeEnrollmentPlacement;
use App\Enums\AcademicStructureStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ImportRowState;
use App\Enums\ImportStatus;
use App\Enums\Role;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\ImportBatch;
use App\Models\ImportedRecord;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Import\CsvReader;
use App\Services\Import\ImportCsvTemplate;
use App\Services\Import\ImportRegistry;
use App\Services\Import\ImportRunner;
use App\Services\Student\StudentService;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Tests\TestCase;

/**
 * A file is checked before it is written, and writing it twice changes the
 * same records instead of copying them.
 */
class ImportTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_the_registry_lists_the_imports(): void
    {
        $imports = app(ImportRegistry::class)->all();

        $this->assertArrayHasKey('students', $imports);
        $this->assertArrayHasKey('staff', $imports);
        $this->assertArrayHasKey('parents', $imports);
        $this->assertArrayHasKey('families', $imports);
    }

    public function test_an_unknown_import_is_refused(): void
    {
        $this->expectException(InvalidValueException::class);

        app(ImportRegistry::class)->get('nothing-like-this');
    }

    public function test_each_import_template_has_a_heading_and_one_sample_row(): void
    {
        $registry = app(ImportRegistry::class);
        $templates = app(ImportCsvTemplate::class);
        $reader = app(CsvReader::class);

        foreach (array_keys($registry->all()) as $key) {
            if ($registry->isWorkbook($key)) {
                continue;
            }

            $importer = $registry->get($key);
            $rows = $reader->parse($templates->csv($importer));

            $this->assertCount(1, $rows);
            $this->assertSame($importer->exampleRow(), $rows[0]);
        }
    }

    public function test_the_registry_lists_school_onboarding(): void
    {
        $imports = app(ImportRegistry::class)->all();

        $this->assertArrayHasKey('school_onboarding', $imports);
        $this->assertSame('School onboarding', $imports['school_onboarding']);
    }

    public function test_a_csv_is_read_by_its_column_names(): void
    {
        $rows = app(CsvReader::class)->parse("Name , Email\nAda Bell,ada.bell@gmail.com\n\nGrace Ola,grace.ola@gmail.com\n");

        $this->assertCount(2, $rows);
        $this->assertSame('Ada Bell', $rows[0]['name']);
        $this->assertSame('grace.ola@gmail.com', $rows[1]['email']);
    }

    public function test_a_file_without_a_heading_row_is_refused(): void
    {
        $this->expectException(InvalidValueException::class);

        app(CsvReader::class)->parse('   ');
    }

    public function test_a_file_missing_a_column_is_refused(): void
    {
        $this->authorized_user(['create import']);

        $this->expectException(InvalidValueException::class);

        app(ImportRunner::class)->stage('staff', [['name' => 'Ada Bell']]);
    }

    public function test_checking_a_file_writes_nothing(): void
    {
        $this->authorized_user(['create import']);

        $batch = app(ImportRunner::class)->stage('staff', [
            $this->staffRow(['email' => 'ada.bell@gmail.com']),
            $this->staffRow(['email' => 'not-an-email']),
        ], 'staff.csv');

        $this->assertSame(ImportStatus::Checked, $batch->status);
        $this->assertSame(2, $batch->row_count);
        $this->assertSame(1, $batch->valid_count);
        $this->assertSame(1, $batch->invalid_count);
        $this->assertSame(0, StaffProfile::count());
        $this->assertSame(0, User::where('email', 'ada.bell@gmail.com')->count());
    }

    public function test_a_bad_row_says_what_is_wrong_and_names_its_line(): void
    {
        $this->authorized_user(['create import']);

        $batch = app(ImportRunner::class)->stage('staff', [
            $this->staffRow(['email' => 'not-an-email']),
        ]);

        $row = $batch->rows()->firstOrFail();

        $this->assertSame(ImportRowState::Invalid, $row->state);
        $this->assertSame(2, $row->line_number);
        $this->assertNotEmpty($row->errors);
    }

    public function test_only_the_good_rows_are_written(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('staff', [
            $this->staffRow(['email' => 'ada.bell@gmail.com', 'name' => 'Ada Bell']),
            $this->staffRow(['email' => 'not-an-email']),
        ]);

        $runner->apply($batch);

        $this->assertSame(ImportStatus::Applied, $batch->fresh()->status);
        $this->assertSame(1, $batch->fresh()->applied_count);
        $this->assertSame(1, StaffProfile::inSchool()->count());
        $this->assertSame('Ada Bell', User::where('email', 'ada.bell@gmail.com')->firstOrFail()->name);
    }

    public function test_the_same_file_can_be_imported_twice(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $runner = app(ImportRunner::class);
        $rows = [$this->staffRow(['source_id' => 'HR-1', 'email' => 'ada.bell@gmail.com', 'job_title' => 'Teacher'])];

        $runner->apply($runner->stage('staff', $rows));
        $rows[0]['job_title'] = 'Head of year';
        $runner->apply($runner->stage('staff', $rows));

        $this->assertSame(1, StaffProfile::inSchool()->count());
        $this->assertSame('Head of year', StaffProfile::inSchool()->firstOrFail()->job_title);
        $this->assertSame(1, ImportedRecord::where('type', 'staff')->where('source_id', 'HR-1')->count());
    }

    public function test_a_row_that_fails_while_writing_keeps_the_others(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]),
            $this->studentRow(['email' => 'grace.ola@gmail.com', 'level' => 'A level that does not exist']),
        ]);

        $runner->apply($batch);

        $this->assertSame(1, $batch->fresh()->applied_count);
        $this->assertSame(1, $this->enrollmentsOf('ada.bell@gmail.com'));
        $this->assertSame(0, $this->enrollmentsOf('grace.ola@gmail.com'));
        $this->assertStringContainsString(
            'A level that does not exist',
            $batch->rows()->broken()->firstOrFail()->errors[0]
        );
    }

    public function test_the_check_refuses_a_row_that_could_not_be_written(): void
    {
        $this->authorized_user(['create import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();

        $batch = app(ImportRunner::class)->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]),
            $this->studentRow(['email' => 'grace.ola@gmail.com', 'level' => 'Level nine', 'section' => $cycleSection->name]),
            $this->studentRow(['email' => 'tom.eze@gmail.com', 'level' => $academicLevel->name, 'section' => 'Z']),
            $this->studentRow(['email' => 'ifeoma.obi@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name, 'gender' => 'F']),
            $this->studentRow(['email' => 'kemi.ade@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name, 'birthday' => '01/04/2012']),
        ]);

        $this->assertSame(1, $batch->valid_count);
        $this->assertSame(4, $batch->invalid_count);
        $this->assertSame(['There is no level called Level nine.'], $batch->rows()->where('line_number', 3)->sole()->errors);
        $this->assertSame(["The level {$academicLevel->name} has no section called Z in this cycle."], $batch->rows()->where('line_number', 4)->sole()->errors);
    }

    public function test_a_parent_import_creates_the_account_and_links_the_child(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $enrollment = StudentRecord::factory()->create([
            'school_id' => $this->workingSchool()->id,
            'admission_number' => 'VS-2026-001',
        ]);
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('parents', [[
            'name' => 'Ananya Rao',
            'email' => 'ananya.rao@example.test',
            'phone' => '9884341413',
            'admission_number' => 'VS-2026-001',
            'relationship' => 'Mother',
            'is_fee_payer' => '1',
        ]]));

        $parent = User::query()->where('email', 'ananya.rao@example.test')->firstOrFail();
        $linked = $parent->parentRecord?->students()->whereKey($enrollment->user_id)->first();

        $this->assertTrue($parent->hasRole(Role::Parent));
        $this->assertSame('9884341413', $parent->phone);
        $this->assertNotNull($linked);
        $this->assertSame('Mother', $linked->pivot->relationship);
        $this->assertTrue((bool) $linked->pivot->is_fee_payer);
    }

    public function test_a_parent_import_refuses_a_learner(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $enrollment = StudentRecord::factory()->create([
            'school_id' => $this->workingSchool()->id,
        ]);
        $enrollment->user->forceFill(['email' => 'learner@example.test'])->save();
        $runner = app(ImportRunner::class);

        $batch = $runner->apply($runner->stage('parents', [[
            'name' => 'Learner Child',
            'email' => 'learner@example.test',
        ]]));

        $this->assertSame(0, $batch->applied_count);
        $this->assertSame(1, $batch->invalid_count);
        $this->assertFalse($enrollment->user->refresh()->hasRole(Role::Parent));
    }

    public function test_a_staff_import_reads_birthday_and_gender(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('staff', [$this->staffRow(['email' => 'ada.bell@gmail.com'])]));

        $person = User::where('email', 'ada.bell@gmail.com')->firstOrFail();

        $this->assertStringStartsWith('1990-04-01', (string) $person->getRawOriginal('birthday'));
        $this->assertSame('Female', $person->gender);
        $this->assertContains('birthday', app(ImportRegistry::class)->get('staff')->optionalColumns());
    }

    public function test_the_counts_add_up_after_writing(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $runner = app(ImportRunner::class);
        $batch = $runner->stage('staff', [
            $this->staffRow(['email' => 'ada.bell@gmail.com']),
            $this->staffRow(['email' => 'grace.ola@gmail.com']),
        ]);
        StudentRecord::factory()->create([
            'user_id' => User::factory()->create(['email' => 'grace.ola@gmail.com'])->id,
            'school_id' => $this->workingSchool()->id,
        ]);

        $batch = $runner->apply($batch);

        $this->assertSame(1, $batch->applied_count);
        $this->assertSame(1, $batch->valid_count);
        $this->assertSame(1, $batch->invalid_count);
    }

    public function test_a_student_import_places_the_student(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]),
        ]));

        $enrollment = $this->enrollmentOf('ada.bell@gmail.com');

        $this->assertSame($cycleSection->id, $enrollment->academic_cycle_section_id);
        $this->assertSame(1, $enrollment->placements()->count());
        $this->assertTrue($enrollment->user->hasRole('student'));
    }

    public function test_a_student_import_can_omit_gender(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);
        $row = $this->studentRow([
            'email' => 'ada.bell@gmail.com',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
        ]);
        unset($row['gender']);

        $batch = $runner->stage('students', [$row]);
        $runner->apply($batch);

        $enrollment = $this->enrollmentOf('ada.bell@gmail.com');

        $this->assertSame(1, $batch->fresh()->applied_count);
        $this->assertNull($enrollment->user->gender);
    }

    public function test_a_student_import_opens_a_withdrawn_enrollment_again(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);
        $row = $this->studentRow([
            'source_id' => 'SIS-1',
            'email' => 'ada.bell@gmail.com',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
        ]);

        $runner->apply($runner->stage('students', [$row]));
        $enrollment = $this->enrollmentOf('ada.bell@gmail.com');
        app(StudentService::class)->deleteStudent($enrollment->user);

        $this->assertTrue($enrollment->fresh()->status->isClosed());
        $this->assertSoftDeleted($enrollment->user);

        $batch = $runner->apply($runner->stage('students', [$row]));
        $enrollment = $this->enrollmentOf('ada.bell@gmail.com');

        $this->assertSame(1, $batch->applied_count);
        $this->assertSame(EnrollmentStatus::Active, $enrollment->status);
        $this->assertSame($cycleSection->id, $enrollment->academic_cycle_section_id);
        $this->assertNotSoftDeleted($enrollment->user);
        $this->assertSame(1, $this->enrollmentsOf('ada.bell@gmail.com'));
    }

    public function test_a_student_import_never_makes_a_second_enrollment(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        [$otherLevel, $otherSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);
        $row = $this->studentRow(['source_id' => 'SIS-1', 'email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]);

        $runner->apply($runner->stage('students', [$row]));
        $row['level'] = $otherLevel->name;
        $row['section'] = $otherSection->name;
        $runner->apply($runner->stage('students', [$row]));

        $this->assertSame(1, $this->enrollmentsOf('ada.bell@gmail.com'));

        $enrollment = $this->enrollmentOf('ada.bell@gmail.com');

        $this->assertSame($otherSection->id, $enrollment->academic_cycle_section_id);
        $this->assertSame(2, $enrollment->placements()->count());
    }

    public function test_a_student_import_refuses_a_learner_who_attends_another_school(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $sibling = School::factory()->create(['organization_id' => $this->workingSchool()->organization_id, 'name' => 'Hill Campus']);
        $learner = User::factory()->create(['email' => 'ada.bell@gmail.com']);
        StudentRecord::factory()->create(['user_id' => $learner->id, 'school_id' => $sibling->id, 'status' => EnrollmentStatus::Active]);
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]),
        ]);
        $runner->apply($batch);

        $this->assertSame(0, $batch->fresh()->applied_count);
        $this->assertSame(0, $this->enrollmentsOf('ada.bell@gmail.com'));
        $this->assertStringContainsString('Hill Campus', $batch->rows()->broken()->firstOrFail()->errors[0]);
    }

    public function test_a_student_import_never_names_a_school_of_another_organization(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $stranger = School::factory()->create(['name' => 'Far Academy']);
        $learner = User::factory()->create(['email' => 'ada.bell@gmail.com']);
        StudentRecord::factory()->create(['user_id' => $learner->id, 'school_id' => $stranger->id, 'status' => EnrollmentStatus::Active]);
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]),
        ]);
        $runner->apply($batch);

        $this->assertSame(0, $this->enrollmentsOf('ada.bell@gmail.com'));
        $this->assertSame('This learner is enrolled at another school. Ask that school to move or transfer them.', $batch->rows()->broken()->firstOrFail()->errors[0]);
    }

    public function test_a_staff_import_refuses_a_learner(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $learner = User::factory()->create(['email' => 'ada.bell@gmail.com']);
        StudentRecord::factory()->create(['user_id' => $learner->id, 'school_id' => $this->workingSchool()->id, 'status' => EnrollmentStatus::Active]);
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('staff', [$this->staffRow(['email' => 'ada.bell@gmail.com'])]);
        $runner->apply($batch);

        $this->assertSame(0, $batch->fresh()->applied_count);
        $this->assertSame(0, StaffProfile::query()->where('user_id', $learner->id)->count());
        $this->assertSame('This person is still a learner. A learner cannot be made staff.', $batch->rows()->broken()->firstOrFail()->errors[0]);
    }

    public function test_a_student_import_refuses_a_member_of_staff(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $teacher = $this->memberOf($this->workingSchool(), User::factory()->create(['email' => 'ada.bell@gmail.com']));
        $teacher->assignRole(Role::Teacher);
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]),
        ]);
        $runner->apply($batch);

        $this->assertSame(0, $batch->fresh()->applied_count);
        $this->assertSame(0, $this->enrollmentsOf('ada.bell@gmail.com'));
        $this->assertStringContainsString('works as staff', $batch->rows()->broken()->firstOrFail()->errors[0]);
    }

    public function test_a_student_import_refuses_an_admission_number_the_school_uses(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id, 'admission_number' => 'ADM/001']);
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name, 'admission_number' => 'ADM/001']),
            $this->studentRow(['email' => 'grace.ola@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name, 'admission_number' => '']),
        ]);
        $runner->apply($batch);

        $this->assertSame(1, $batch->fresh()->applied_count);
        $this->assertSame('Admission number ADM/001 is already used in this school.', $batch->rows()->broken()->firstOrFail()->errors[0]);
        $this->assertNotNull($this->enrollmentOf('grace.ola@gmail.com')->admission_number);
    }

    public function test_a_fault_while_writing_a_row_does_not_show_its_details(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $this->mock(ChangeEnrollmentPlacement::class)
            ->shouldReceive('place')
            ->andThrow(new RuntimeException('SQLSTATE[HY000]: secret table detail'));
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('students', [
            $this->studentRow(['email' => 'ada.bell@gmail.com', 'level' => $academicLevel->name, 'section' => $cycleSection->name]),
        ]);
        $runner->apply($batch);

        $this->assertSame('This row could not be written. Nothing from it was saved.', $batch->rows()->broken()->firstOrFail()->errors[0]);
        $this->assertSame(0, $this->enrollmentsOf('ada.bell@gmail.com'));
    }

    public function test_an_import_is_written_once(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $runner = app(ImportRunner::class);
        $batch = $runner->stage('staff', [$this->staffRow(['email' => 'ada.bell@gmail.com'])]);
        $runner->apply($batch);

        $this->expectException(InvalidValueException::class);

        $runner->apply($batch);
    }

    public function test_a_stale_copy_of_a_written_import_is_refused(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $runner = app(ImportRunner::class);
        $batch = $runner->stage('staff', [$this->staffRow(['email' => 'ada.bell@gmail.com'])]);
        $staleCopy = ImportBatch::findOrFail($batch->id);

        $runner->apply($batch);

        $this->assertThrows(fn () => $runner->apply($staleCopy), InvalidValueException::class);
        $this->assertThrows(fn () => $runner->cancel($staleCopy), InvalidValueException::class);
        $this->assertSame(1, StaffProfile::inSchool()->count());
        $this->assertSame(ImportStatus::Applied, $batch->fresh()->status);
    }

    public function test_the_same_parent_may_repeat_a_source_id_for_a_second_child(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $first = StudentRecord::factory()->create([
            'school_id' => $this->workingSchool()->id,
            'admission_number' => 'VS-TWIN-1',
        ]);
        $second = StudentRecord::factory()->create([
            'school_id' => $this->workingSchool()->id,
            'admission_number' => 'VS-TWIN-2',
        ]);
        $runner = app(ImportRunner::class);

        $batch = $runner->stage('parents', [
            [
                'name' => 'Ananya Rao',
                'email' => 'ananya.rao@example.test',
                'source_id' => 'PAR-TWIN',
                'admission_number' => 'VS-TWIN-1',
            ],
            [
                'name' => 'Ananya Rao',
                'email' => 'ananya.rao@example.test',
                'source_id' => 'PAR-TWIN',
                'admission_number' => 'VS-TWIN-2',
            ],
        ]);

        $this->assertSame(2, $batch->valid_count);
        $this->assertSame(0, $batch->invalid_count);

        $runner->apply($batch);

        $parent = User::query()->where('email', 'ananya.rao@example.test')->firstOrFail();
        $linked = $parent->parentRecord?->students()->pluck('users.id')->all() ?? [];

        $this->assertEqualsCanonicalizing([$first->user_id, $second->user_id], $linked);
    }

    public function test_a_parent_import_can_use_an_email_a_deleted_learner_once_held(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'name' => 'S Garanesh Raj',
                'email' => 'pspriya1819@gmail.com',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $formerLearner = $this->enrollmentOf('pspriya1819@gmail.com');
        app(StudentService::class)->deleteStudent($formerLearner->user);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'name' => 'S Garanesh Raj',
                'email' => 'child001@example.test',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $batch = $runner->apply($runner->stage('parents', [[
            'name' => 'P. Shanmuga Priya',
            'email' => 'pspriya1819@gmail.com',
            'source_id' => 'PAR-001',
            'student_email' => 'child001@example.test',
            'relationship' => 'Mother',
            'is_fee_payer' => '1',
        ]]));

        $parent = User::query()->where('email', 'pspriya1819@gmail.com')->first();
        $learner = User::query()->where('email', 'child001@example.test')->first();

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertNotNull($parent);
        $this->assertNotNull($learner);
        $this->assertTrue($parent->hasRole(Role::Parent));
        $this->assertFalse($parent->is($learner));
        $this->assertNotNull($parent->parentRecord?->students()->whereKey($learner->id)->first());
        $this->assertNotSame('pspriya1819@gmail.com', $formerLearner->user()->withTrashed()->first()?->email);
    }

    public function test_a_family_import_writes_the_child_and_links_both_parents(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $batch = $runner->apply($runner->stage('families', [[
            'student_name' => 'S Garanesh Raj',
            'student_email' => 'child001@example.test',
            'birthday' => '2022-04-08',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
            'student_source_id' => 'CHILD-001',
            'gender' => 'Male',
            'address' => 'No.81, Brindavan Nagar',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'nationality' => 'Indian',
            'mother_name' => 'P. Shanmuga Priya',
            'mother_phone' => '9840931087',
            'mother_email' => 'pspriya1819@gmail.com',
            'mother_source_id' => 'PAR-001',
            'mother_is_fee_payer' => '1',
            'father_name' => 'A T Senthil Kumar',
            'father_phone' => '9962855522',
            'father_email' => 'ats3004@gmail.com',
            'father_source_id' => 'PAR-002',
            'father_is_fee_payer' => '0',
        ]]));

        $learner = User::query()->where('email', 'child001@example.test')->firstOrFail();
        $mother = User::query()->where('email', 'pspriya1819@gmail.com')->firstOrFail();
        $father = User::query()->where('email', 'ats3004@gmail.com')->firstOrFail();

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertTrue($learner->hasRole(Role::Student));
        $this->assertTrue($mother->hasRole(Role::Parent));
        $this->assertTrue($father->hasRole(Role::Parent));
        $this->assertNotNull($mother->parentRecord?->students()->whereKey($learner->id)->first());
        $this->assertNotNull($father->parentRecord?->students()->whereKey($learner->id)->first());
        $this->assertTrue((bool) $mother->parentRecord?->students()->whereKey($learner->id)->first()?->pivot->is_fee_payer);
    }

    public function test_a_parent_import_takes_an_email_still_held_by_a_deleted_learner(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-OLD',
                'name' => 'S Garanesh Raj',
                'email' => 'pspriya1819@gmail.com',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $formerLearner = $this->enrollmentOf('pspriya1819@gmail.com');
        app(StudentService::class)->deleteStudent($formerLearner->user);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-NEW',
                'name' => 'S Garanesh Raj',
                'email' => 'child001@example.test',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $batch = $runner->apply($runner->stage('parents', [[
            'name' => 'P. Shanmuga Priya',
            'email' => 'pspriya1819@gmail.com',
            'student_email' => 'child001@example.test',
            'relationship' => 'Mother',
            'is_fee_payer' => '1',
        ]]));

        $parent = User::query()->where('email', 'pspriya1819@gmail.com')->first();
        $learner = User::query()->where('email', 'child001@example.test')->first();

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertNotNull($parent);
        $this->assertNotNull($learner);
        $this->assertFalse($parent->is($learner));
        $this->assertTrue($parent->hasRole(Role::Parent));
        $this->assertNotNull($parent->parentRecord?->students()->whereKey($learner->id)->first());
        $this->assertNotSame($formerLearner->user_id, $parent->id);
    }

    public function test_a_student_import_refuses_an_email_another_account_holds(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'email' => 'shared.child@example.test',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $batch = $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-009',
                'name' => 'S Garaneka',
                'email' => 'shared.child@example.test',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $this->assertSame(0, $batch->applied_count);
        $this->assertSame(['Another account already uses shared.child@example.test.'], $batch->rows()->first()?->errors);
        $this->assertSame(1, $this->enrollmentsOf('shared.child@example.test'));
    }

    public function test_a_family_import_restores_learners_after_they_were_deleted(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);
        $row = [
            'student_name' => 'S Garanesh Raj',
            'student_email' => 'child001@example.test',
            'birthday' => '2022-04-08',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
            'student_source_id' => 'CHILD-001',
            'gender' => 'Male',
            'mother_name' => 'P. Shanmuga Priya',
            'mother_email' => 'pspriya1819@gmail.com',
            'mother_source_id' => 'PAR-001',
            'mother_is_fee_payer' => '1',
            'father_name' => 'A T Senthil Kumar',
            'father_email' => 'ats3004@gmail.com',
            'father_source_id' => 'PAR-002',
            'father_is_fee_payer' => '0',
        ];

        $runner->apply($runner->stage('families', [$row]));
        $enrollment = $this->enrollmentOf('child001@example.test');
        app(StudentService::class)->deleteStudent($enrollment->user);

        $batch = $runner->apply($runner->stage('families', [$row]));
        $learner = User::query()->where('email', 'child001@example.test')->first();

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertNotNull($learner);
        $this->assertNotSoftDeleted($learner);
        $this->assertSame(EnrollmentStatus::Active, $this->enrollmentOf('child001@example.test')->status);
    }

    public function test_a_family_import_restores_learners_first_brought_in_as_students(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'name' => 'S Garanesh Raj',
                'email' => 'child001@example.test',
                'birthday' => '2022-04-08',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $enrollment = $this->enrollmentOf('child001@example.test');
        app(StudentService::class)->deleteStudent($enrollment->user);

        $batch = $runner->apply($runner->stage('families', [[
            'student_name' => 'S Garanesh Raj',
            'student_email' => 'child001@example.test',
            'birthday' => '2022-04-08',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
            'student_source_id' => 'CHILD-001',
            'mother_name' => 'P. Shanmuga Priya',
            'mother_email' => 'pspriya1819@gmail.com',
            'mother_is_fee_payer' => '1',
        ]]));

        $learner = User::query()->where('email', 'child001@example.test')->first();

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertNotNull($learner);
        $this->assertNotSoftDeleted($learner);
        $this->assertSame(EnrollmentStatus::Active, $this->enrollmentOf('child001@example.test')->status);
        $this->assertNotNull(
            User::query()->where('email', 'pspriya1819@gmail.com')->first()
                ?->parentRecord?->students()->whereKey($learner->id)->first()
        );
    }

    public function test_a_family_import_updates_learners_first_brought_in_as_students(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-002',
                'name' => 'A. Ajith Kumar',
                'email' => 'child002@example.test',
                'birthday' => '2021-11-19',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $batch = $runner->apply($runner->stage('families', [[
            'student_name' => 'A. Ajith Kumar',
            'student_email' => 'child002@example.test',
            'birthday' => '2021-11-19',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
            'student_source_id' => 'CHILD-002',
            'mother_name' => 'Priyadarshini M.G.S',
            'mother_email' => 'priyadarshini5001@gmail.com',
            'mother_is_fee_payer' => '1',
        ]]));

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertSame(1, $this->enrollmentsOf('child002@example.test'));
    }

    public function test_a_family_file_restores_twins_after_the_students_were_deleted(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'name' => 'S Garanesh Raj',
                'email' => 'child001@example.test',
                'birthday' => '2022-04-08',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
            $this->studentRow([
                'source_id' => 'CHILD-009',
                'name' => 'S Garaneka',
                'email' => 'child009@example.test',
                'birthday' => '2022-04-08',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        foreach (['child001@example.test', 'child009@example.test'] as $email) {
            app(StudentService::class)->deleteStudent($this->enrollmentOf($email)->user);
        }

        $batch = $runner->apply($runner->stage('families', [
            [
                'student_name' => 'S Garanesh Raj',
                'student_email' => 'child001@example.test',
                'birthday' => '2022-04-08',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
                'student_source_id' => 'CHILD-001',
                'gender' => 'Male',
                'mother_name' => 'P. Shanmuga Priya',
                'mother_email' => 'pspriya1819@gmail.com',
                'mother_source_id' => 'PAR-001',
                'mother_is_fee_payer' => '1',
                'father_name' => 'A T Senthil Kumar',
                'father_email' => 'ats3004@gmail.com',
                'father_source_id' => 'PAR-002',
                'father_is_fee_payer' => '0',
            ],
            [
                'student_name' => 'S Garaneka',
                'student_email' => 'child009@example.test',
                'birthday' => '2022-04-08',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
                'student_source_id' => 'CHILD-009',
                'gender' => 'Female',
                'mother_name' => 'P. Shanmuga Priya',
                'mother_email' => 'pspriya1819@gmail.com',
                'mother_source_id' => 'PAR-001',
                'mother_is_fee_payer' => '1',
                'father_name' => 'A T Senthil Kumar',
                'father_email' => 'ats3004@gmail.com',
                'father_source_id' => 'PAR-002',
                'father_is_fee_payer' => '0',
            ],
        ]));

        $errors = $batch->rows()->get()->map(fn ($row) => $row->line_number.': '.implode(' ', $row->errors ?? []))->all();

        $this->assertSame(2, $batch->applied_count, implode(' | ', $errors));
        $this->assertSame(EnrollmentStatus::Active, $this->enrollmentOf('child001@example.test')->status);
        $this->assertSame(EnrollmentStatus::Active, $this->enrollmentOf('child009@example.test')->status);
    }

    public function test_a_family_import_gives_a_parent_the_phone_a_deleted_child_still_holds(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-016',
                'name' => 'K. V. Yazhini',
                'email' => 'child016@example.test',
                'phone' => '6380134740',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $child = $this->enrollmentOf('child016@example.test')->user;
        app(StudentService::class)->deleteStudent($child);

        $batch = $runner->apply($runner->stage('families', [[
            'student_name' => 'K. V. Yazhini',
            'student_email' => 'child016@example.test',
            'birthday' => '2024-09-24',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
            'student_source_id' => 'CHILD-016',
            'mother_name' => 'G. Vaishnavi',
            'mother_email' => 'vaishnavi@example.test',
            'mother_phone' => '6380134740',
            'mother_is_fee_payer' => '1',
        ]]));

        $learner = User::query()->where('email', 'child016@example.test')->first();
        $mother = User::query()->where('email', 'vaishnavi@example.test')->first();

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertNotNull($learner);
        $this->assertNotNull($mother);
        $this->assertNull($learner->phone);
        $this->assertSame('6380134740', $mother->phone);
    }

    public function test_a_family_import_splits_twins_who_still_share_one_deleted_account(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'name' => 'S Garanesh Raj',
                'email' => 'child009@example.test',
                'phone' => '9840931087',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $shared = $this->enrollmentOf('child009@example.test');
        ImportedRecord::query()->create([
            'school_id' => $this->workingSchool()->id,
            'type' => 'students',
            'source_id' => 'CHILD-009',
            'subject_type' => $shared->getMorphClass(),
            'subject_id' => $shared->id,
        ]);
        app(StudentService::class)->deleteStudent($shared->user);

        $batch = $runner->apply($runner->stage('families', [
            [
                'student_name' => 'S Garanesh Raj',
                'student_email' => 'child001@example.test',
                'birthday' => '2022-04-08',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
                'student_source_id' => 'CHILD-001',
                'mother_name' => 'P. Shanmuga Priya',
                'mother_email' => 'pspriya1819@example.test',
                'mother_phone' => '9840931087',
                'mother_is_fee_payer' => '1',
            ],
            [
                'student_name' => 'S Garaneka',
                'student_email' => 'child009@example.test',
                'birthday' => '2022-04-08',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
                'student_source_id' => 'CHILD-009',
                'mother_name' => 'P. Shanmuga Priya',
                'mother_email' => 'pspriya1819@example.test',
                'mother_phone' => '9840931087',
                'mother_is_fee_payer' => '1',
            ],
        ]));

        $errors = $batch->rows()->get()->map(fn ($row) => $row->line_number.': '.implode(' ', $row->errors ?? []))->all();

        $this->assertSame(2, $batch->applied_count, implode(' | ', $errors));
        $this->assertNotSame(
            $this->enrollmentOf('child001@example.test')->id,
            $this->enrollmentOf('child009@example.test')->id,
        );
        $this->assertSame('9840931087', User::query()->where('email', 'pspriya1819@example.test')->first()?->phone);
    }

    public function test_a_family_import_can_name_only_one_parent(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $batch = $runner->apply($runner->stage('families', [[
            'student_name' => 'A. Miruthula',
            'student_email' => 'child005@example.test',
            'birthday' => '2022-12-14',
            'level' => $academicLevel->name,
            'section' => $cycleSection->name,
            'student_source_id' => 'CHILD-005',
            'mother_name' => 'B. Aishwarya',
            'mother_email' => 'aishwarya.b17071997@gmail.com',
            'mother_is_fee_payer' => '1',
            'father_name' => null,
            'father_email' => null,
        ]]));

        $learner = User::query()->where('email', 'child005@example.test')->firstOrFail();
        $mother = User::query()->where('email', 'aishwarya.b17071997@gmail.com')->firstOrFail();

        $this->assertSame(1, $batch->applied_count, implode(' ', $batch->rows()->first()?->errors ?? []));
        $this->assertNotNull($mother->parentRecord?->students()->whereKey($learner->id)->first());
    }

    public function test_twins_imported_on_one_email_can_be_split_and_linked_to_parents(): void
    {
        $this->authorized_user(['create import', 'apply import', 'delete student']);
        [$academicLevel, $cycleSection] = $this->levelAndSection();
        $runner = app(ImportRunner::class);

        $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'name' => 'S Garanesh Raj',
                'email' => 'pspriya1819@gmail.com',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $shared = $this->enrollmentOf('pspriya1819@gmail.com');
        ImportedRecord::query()->create([
            'school_id' => $this->workingSchool()->id,
            'type' => 'students',
            'source_id' => 'CHILD-009',
            'subject_type' => $shared->getMorphClass(),
            'subject_id' => $shared->id,
        ]);

        foreach (StudentRecord::inSchool()->with('user')->get() as $enrollment) {
            if ($enrollment->user !== null && !$enrollment->user->trashed()) {
                app(StudentService::class)->deleteStudent($enrollment->user);
            }
        }

        $students = $runner->apply($runner->stage('students', [
            $this->studentRow([
                'source_id' => 'CHILD-001',
                'name' => 'S Garanesh Raj',
                'email' => 'child001@example.test',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
            $this->studentRow([
                'source_id' => 'CHILD-009',
                'name' => 'S Garaneka',
                'email' => 'child009@example.test',
                'level' => $academicLevel->name,
                'section' => $cycleSection->name,
            ]),
        ]));

        $parents = $runner->apply($runner->stage('parents', [
            [
                'name' => 'P. Shanmuga Priya',
                'email' => 'pspriya1819@gmail.com',
                'source_id' => 'PAR-001',
                'student_email' => 'child001@example.test',
                'relationship' => 'Mother',
                'is_fee_payer' => '1',
            ],
            [
                'name' => 'A T Senthil Kumar',
                'email' => 'ats3004@gmail.com',
                'source_id' => 'PAR-002',
                'student_email' => 'child001@example.test',
                'relationship' => 'Father',
                'is_fee_payer' => '0',
            ],
            [
                'name' => 'P. Shanmuga Priya',
                'email' => 'pspriya1819@gmail.com',
                'source_id' => 'PAR-001',
                'student_email' => 'child009@example.test',
                'relationship' => 'Mother',
                'is_fee_payer' => '1',
            ],
            [
                'name' => 'A T Senthil Kumar',
                'email' => 'ats3004@gmail.com',
                'source_id' => 'PAR-002',
                'student_email' => 'child009@example.test',
                'relationship' => 'Father',
                'is_fee_payer' => '0',
            ],
        ]));

        $studentErrors = $students->rows()->get()->map(fn ($row) => $row->line_number.': '.implode(' ', $row->errors ?? []))->all();
        $parentErrors = $parents->rows()->get()->map(fn ($row) => $row->line_number.': '.implode(' ', $row->errors ?? []))->all();

        $this->assertSame(2, $students->applied_count, implode(' | ', $studentErrors));
        $this->assertNotNull(User::query()->where('email', 'child001@example.test')->first(), implode(' | ', $studentErrors));
        $this->assertNotNull(User::query()->where('email', 'child009@example.test')->first(), implode(' | ', $studentErrors));
        $this->assertSame(4, $parents->applied_count, implode(' | ', $parentErrors));
    }

    public function test_a_parent_source_id_shared_by_two_emails_is_an_error(): void
    {
        $this->authorized_user(['create import']);

        $batch = app(ImportRunner::class)->stage('parents', [
            ['name' => 'Ananya Rao', 'email' => 'ananya.rao@example.test', 'source_id' => 'PAR-1'],
            ['name' => 'Ravi Rao', 'email' => 'ravi.rao@example.test', 'source_id' => 'PAR-1'],
        ]);

        $this->assertSame(1, $batch->valid_count);
        $this->assertSame(['Line 2 already names this source id.'], $batch->rows()->where('line_number', 3)->sole()->errors);
    }

    public function test_a_source_id_named_twice_in_one_file_is_an_error(): void
    {
        $this->authorized_user(['create import']);

        $batch = app(ImportRunner::class)->stage('staff', [
            $this->staffRow(['source_id' => 'HR-1', 'email' => 'ada.bell@gmail.com']),
            $this->staffRow(['source_id' => 'HR-1', 'email' => 'grace.ola@gmail.com']),
        ]);

        $this->assertSame(1, $batch->valid_count);
        $this->assertSame(1, $batch->invalid_count);
        $this->assertSame(['Line 2 already names this source id.'], $batch->rows()->where('line_number', 3)->sole()->errors);
    }

    public function test_a_file_saved_by_excel_reads_its_first_column(): void
    {
        $rows = app(CsvReader::class)->parse("\xEF\xBB\xBFsource_id,name\nHR-1,Ada Bell\n");

        $this->assertSame([['source_id' => 'HR-1', 'name' => 'Ada Bell']], $rows);
    }

    public function test_a_cell_typed_on_two_lines_stays_in_its_row(): void
    {
        $rows = app(CsvReader::class)->parse("name,address,email\r\nAda Bell,\"12 Marina Road\r\nLagos\",ada.bell@gmail.com\r\nGrace Ola,Abuja,grace.ola@gmail.com\r\n");

        $this->assertCount(2, $rows);
        $this->assertSame("12 Marina Road\r\nLagos", $rows[0]['address']);
        $this->assertSame('ada.bell@gmail.com', $rows[0]['email']);
        $this->assertSame('Grace Ola', $rows[1]['name']);
    }

    public function test_a_file_saved_in_the_windows_character_set_keeps_its_accents(): void
    {
        $rows = app(CsvReader::class)->parse(mb_convert_encoding("name\nRenée Adébáyò\n", 'Windows-1252', 'UTF-8'));

        $this->assertSame([['name' => 'Renée Adébáyò']], $rows);
    }

    public function test_a_dropped_import_writes_nothing(): void
    {
        $this->authorized_user(['create import', 'apply import']);
        $runner = app(ImportRunner::class);
        $batch = $runner->stage('staff', [$this->staffRow(['email' => 'ada.bell@gmail.com'])]);

        $runner->cancel($batch);

        $this->assertSame(ImportStatus::Cancelled, $batch->fresh()->status);

        $this->expectException(InvalidValueException::class);

        $runner->apply($batch->fresh());
    }

    public function test_another_school_never_reads_the_import(): void
    {
        $this->authorized_user(['create import', 'read import']);
        $batch = app(ImportRunner::class)->stage('staff', [$this->staffRow(['email' => 'ada.bell@gmail.com'])]);

        $this->authorized_user(['read import', 'apply import'], School::factory()->create());

        $this->assertFalse(Gate::forUser(auth()->user())->allows('view', $batch));
        $this->assertFalse(Gate::forUser(auth()->user())->allows('apply', $batch));
    }

    public function test_writing_an_import_needs_its_own_permission(): void
    {
        $this->authorized_user(['create import', 'read import']);
        $batch = ImportBatch::create(['school_id' => $this->workingSchool()->id, 'type' => 'staff']);

        $this->assertTrue(Gate::forUser(auth()->user())->allows('view', $batch));
        $this->assertFalse(Gate::forUser(auth()->user())->allows('apply', $batch));
    }

    /**
     * Count the enrollments of one person in the working school.
     */
    private function enrollmentsOf(string $email): int
    {
        return StudentRecord::inSchool()
            ->whereHas('user', fn ($query) => $query->where('email', $email))
            ->count();
    }

    /**
     * Get the enrollment of one person in the working school.
     */
    private function enrollmentOf(string $email): StudentRecord
    {
        return StudentRecord::inSchool()
            ->whereHas('user', fn ($query) => $query->where('email', $email))
            ->firstOrFail();
    }

    /**
     * Build one row of a staff file.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function staffRow(array $values = []): array
    {
        return $values + [
            'source_id' => null,
            'name' => 'Ada Bell',
            'email' => 'ada.bell@gmail.com',
            'birthday' => '1990-04-01',
            'gender' => 'Female',
            'staff_number' => null,
            'job_title' => 'Teacher',
            'department' => 'Science',
            'employment_type' => 'full_time',
            'joined_on' => '2024-09-01',
        ];
    }

    /**
     * Build one row of a student file.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function studentRow(array $values = []): array
    {
        return $values + [
            'source_id' => null,
            'name' => 'Ada Bell',
            'email' => 'ada.bell@gmail.com',
            'birthday' => '2012-04-01',
            'gender' => 'Female',
            'level' => 'Level one',
            'section' => 'Section one',
            'admission_number' => null,
            'admission_date' => '2024-09-01',
        ];
    }

    /**
     * Make an academic level with one active cycle section in the working school.
     *
     * @return array{0: AcademicLevel, 1: AcademicCycleSection}
     */
    private function levelAndSection(): array
    {
        $school = $this->workingSchool();
        $academicLevel = AcademicLevel::factory()->create(['school_id' => $school->id]);
        $academicCycleSection = AcademicCycleSection::factory()->create([
            'school_id' => $school->id,
            'academic_year_id' => current_academic_year_id(),
            'academic_level_id' => $academicLevel->id,
            'status' => AcademicStructureStatus::Active,
        ]);

        return [$academicLevel, $academicCycleSection];
    }
}
