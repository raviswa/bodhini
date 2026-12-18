<?php

namespace Tests\Feature;

use App\Enums\AcademicPeriodStatus;
use App\Enums\AcademicPeriodType;
use App\Enums\CourseOfferingStatus;
use App\Enums\ImportRowState;
use App\Enums\ImportStatus;
use App\Enums\RosterMode;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\CourseOffering;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\ParentRecord;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\User;
use App\Services\Import\SchoolOnboardingCoordinator;
use App\Services\Import\SchoolOnboardingSheets;
use App\Services\Import\SchoolOnboardingWorkbook;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

class SchoolOnboardingImportTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_the_onboarding_template_is_an_xlsx_with_expected_sheets(): void
    {
        $this->authorized_user(['create import']);

        $response = $this->get(route('imports.template', SchoolOnboardingSheets::WORKBOOK_TYPE));

        $response->assertOk();
        $response->assertDownload('bodhini-school-onboarding-template.xlsx');

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'onboarding-template-'.uniqid('', true).'.xlsx';
        file_put_contents($path, $response->getFile()->getContent());

        $sheets = app(SchoolOnboardingWorkbook::class)->read($path);
        @unlink($path);

        $this->assertSame(SchoolOnboardingSheets::titles(), array_keys($sheets));
    }

    public function test_staging_rejects_an_unknown_sheet(): void
    {
        $this->authorized_user(['create import']);

        $path = $this->writeWorkbook([
            'Mystery' => [
                ['name'],
                ['Nope'],
            ],
        ]);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Unknown sheet');

        try {
            app(SchoolOnboardingCoordinator::class)->stage($path, 'bad.xlsx', auth()->user());
        } finally {
            @unlink($path);
        }
    }

    public function test_staging_rejects_a_sheet_missing_required_columns(): void
    {
        $this->authorized_user(['create import']);

        $path = $this->writeWorkbook([
            'Classes' => [
                ['code'],
                ['G1'],
            ],
        ]);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Sheet "Classes"');

        try {
            app(SchoolOnboardingCoordinator::class)->stage($path, 'classes.xlsx', auth()->user());
        } finally {
            @unlink($path);
        }
    }

    public function test_a_happy_path_workbook_creates_structure_people_and_fees(): void
    {
        $this->authorized_user(['create import', 'apply import']);

        $path = $this->writeHappyPathWorkbook();

        try {
            $coordinator = app(SchoolOnboardingCoordinator::class);
            $batch = $coordinator->stage($path, 'onboarding.xlsx', auth()->user());

            $this->assertSame(ImportStatus::Checked, $batch->status);
            $this->assertSame(0, $batch->invalid_count);
            $this->assertGreaterThan(0, $batch->valid_count);
            $this->assertSame(0, AcademicLevel::inSchool()->where('name', 'Grade 1')->count());

            $batch = $coordinator->apply($batch);

            $this->assertSame(ImportStatus::Applied, $batch->status);
            $this->assertGreaterThan(0, $batch->applied_count);

            $year = AcademicYear::inSchool()->whereDate('starts_on', '2030-06-01')->first();
            $this->assertNotNull($year);
            $this->assertNotSame(AcademicPeriodStatus::Draft, $year->status);
            $this->assertSame($year->id, current_academic_year_id());

            $level = AcademicLevel::inSchool()->where('name', 'Grade 1')->firstOrFail();
            $section = AcademicCycleSection::inSchool()
                ->where('academic_year_id', $year->id)
                ->where('academic_level_id', $level->id)
                ->where('name', 'A')
                ->firstOrFail();

            $this->assertSame(1, Subject::inSchool()->where('name', 'Mathematics')->count());
            $this->assertGreaterThanOrEqual(1, CourseOffering::inSchool()->where('subject_id', Subject::inSchool()->where('name', 'Mathematics')->value('id'))->count());
            $this->assertSame(1, StaffProfile::inSchool()->whereRelation('user', 'email', 'teacher.onboard@example.test')->count());

            $enrollment = StudentRecord::inSchool()
                ->whereRelation('user', 'email', 'learner.onboard@example.test')
                ->firstOrFail();
            $this->assertSame($section->id, $enrollment->academic_cycle_section_id);

            $parent = User::query()->where('email', 'parent.onboard@example.test')->firstOrFail();
            $this->assertTrue($parent->hasRole('parent'));
            $this->assertTrue(
                ParentRecord::query()->where('user_id', $parent->id)->whereHas('students', fn ($q) => $q->whereKey($enrollment->user_id))->exists()
            );

            $category = FeeCategory::inSchool()->where('name', 'Tuition')->firstOrFail();
            $this->assertSame(1, Fee::query()->where('fee_category_id', $category->id)->where('name', 'Term 1 Tuition')->count());
        } finally {
            @unlink($path);
        }
    }

    public function test_students_need_matching_level_and_section_from_earlier_sheets(): void
    {
        $this->authorized_user(['create import']);

        $path = $this->writeWorkbook([
            'Calendar' => [
                ['starts_on', 'ends_on'],
                ['2030-06-01', '2031-03-31'],
            ],
            'Terms' => [
                ['name', 'type', 'starts_on', 'ends_on'],
                ['Term 1', AcademicPeriodType::Term->value, '2030-06-01', '2030-09-30'],
            ],
            'Classes' => [
                ['name'],
                ['Grade 1'],
            ],
            'Sections' => [
                ['level', 'name'],
                ['Grade 1', 'A'],
            ],
            'Students' => [
                ['name', 'email', 'birthday', 'level', 'section'],
                ['Ada Bell', 'ada.onboard@example.test', '2015-04-01', 'Grade 9', 'A'],
            ],
        ]);

        try {
            $batch = app(SchoolOnboardingCoordinator::class)->stage($path, 'students.xlsx', auth()->user());
            $students = $batch->children()->where('type', 'onboarding_students')->firstOrFail();
            $row = $students->rows()->firstOrFail();

            $this->assertSame(ImportRowState::Invalid, $row->state);
            $this->assertSame(1, $batch->invalid_count);
            $this->assertStringContainsString('Grade 9', $row->errors[0]);
        } finally {
            @unlink($path);
        }
    }

    public function test_a_closed_term_offering_is_created_as_draft(): void
    {
        $this->authorized_user(['create import', 'apply import']);

        $path = $this->writeWorkbook([
            'Calendar' => [
                ['starts_on', 'ends_on'],
                ['2026-01-01', '2027-06-30'],
            ],
            'Terms' => [
                ['name', 'type', 'starts_on', 'ends_on'],
                ['Past Term', AcademicPeriodType::Term->value, '2026-01-01', '2026-06-30'],
                ['Later Term', AcademicPeriodType::Term->value, '2026-07-01', '2027-06-30'],
            ],
            'Classes' => [
                ['name'],
                ['Grade 1'],
            ],
            'Sections' => [
                ['level', 'name'],
                ['Grade 1', 'A'],
            ],
            'Subjects' => [
                ['name', 'short_name'],
                ['History', 'Hist'],
            ],
            'Offerings' => [
                ['subject', 'level', 'period', 'section', 'roster_mode'],
                ['History', 'Grade 1', 'Past Term', 'A', RosterMode::HomeSection->value],
            ],
        ]);

        try {
            $coordinator = app(SchoolOnboardingCoordinator::class);
            $batch = $coordinator->apply($coordinator->stage($path, 'closed.xlsx', auth()->user()));

            $offering = CourseOffering::inSchool()
                ->whereRelation('subject', 'name', 'History')
                ->whereRelation('academicPeriod', 'name', 'Past Term')
                ->firstOrFail();

            $this->assertTrue($offering->academicPeriod->isClosed());
            $this->assertSame(CourseOfferingStatus::Draft, $offering->status);
            $this->assertSame(ImportStatus::Applied, $batch->status);
        } finally {
            @unlink($path);
        }
    }

    /**
     * @param  array<string, list<list<mixed>>>  $sheets
     */
    private function writeWorkbook(array $sheets): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'onboarding-test-'.uniqid('', true).'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);

        $first = true;

        foreach ($sheets as $title => $rows) {
            if ($first) {
                $writer->getCurrentSheet()->setName($title);
                $first = false;
            } else {
                $writer->addNewSheetAndMakeItCurrent();
                $writer->getCurrentSheet()->setName($title);
            }

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }
        }

        $writer->close();

        return $path;
    }

    private function writeHappyPathWorkbook(): string
    {
        return $this->writeWorkbook([
            'Calendar' => [
                ['starts_on', 'ends_on'],
                ['2030-06-01', '2031-03-31'],
            ],
            'Terms' => [
                ['name', 'type', 'starts_on', 'ends_on'],
                ['Term 1', AcademicPeriodType::Term->value, '2030-06-01', '2030-09-30'],
                ['Term 2', AcademicPeriodType::Term->value, '2030-10-01', '2031-03-31'],
            ],
            'Classes' => [
                ['name', 'code', 'position'],
                ['Grade 1', 'G1', '1'],
            ],
            'Sections' => [
                ['level', 'name', 'capacity'],
                ['Grade 1', 'A', '40'],
            ],
            'Subjects' => [
                ['name', 'short_name'],
                ['Mathematics', 'Maths'],
            ],
            'Offerings' => [
                ['subject', 'level', 'period', 'section', 'roster_mode', 'periods_per_week'],
                ['Mathematics', 'Grade 1', 'all', 'A', RosterMode::HomeSection->value, '5'],
            ],
            'Staff' => [
                ['name', 'email', 'birthday', 'gender'],
                ['Priya Teacher', 'teacher.onboard@example.test', '1990-04-01', 'Female'],
            ],
            'Students' => [
                ['name', 'email', 'birthday', 'level', 'section', 'gender'],
                ['Ada Learner', 'learner.onboard@example.test', '2015-04-01', 'Grade 1', 'A', 'Female'],
            ],
            'Guardians' => [
                ['parent_name', 'parent_email', 'student_email', 'relationship', 'is_fee_payer'],
                ['Ananya Parent', 'parent.onboard@example.test', 'learner.onboard@example.test', 'Mother', '1'],
            ],
            'FeeCategories' => [
                ['name', 'description'],
                ['Tuition', 'Term tuition'],
            ],
            'Fees' => [
                ['name', 'category', 'description'],
                ['Term 1 Tuition', 'Tuition', 'Catalogue fee'],
            ],
        ]);
    }
}
