<?php

namespace Tests\Feature;

use App\Enums\AcademicStructureStatus;
use App\Livewire\CreateStudentForm;
use App\Livewire\CreateTeacherForm;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\School;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A new learner or member of staff starts at the location of the school adding them.
 */
class PersonFormLocationDefaultsTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array<string, array{0: class-string, 1: string}>
     */
    public static function createForms(): array
    {
        return [
            'student' => [CreateStudentForm::class, 'create student'],
            'teacher' => [CreateTeacherForm::class, 'create teacher'],
        ];
    }

    #[DataProvider('createForms')]
    public function test_the_form_opens_with_the_school_location(string $form, string $permission): void
    {
        School::factory()->create([
            'organization_id' => $this->workingSchool()->organization_id,
            'country' => 'Malaysia',
            'state' => 'Selangor',
            'city' => 'Shah Alam',
        ]);
        $this->authorized_user([$permission], $this->schoolInChennai());

        Livewire::test($form)
            ->assertSet('country', 'India')
            ->assertSet('state', 'Tamil Nadu')
            ->assertSet('city', 'Chennai')
            ->assertSet('postalCode', '')
            ->assertSee('India')
            ->assertSee('Chennai');
    }

    #[DataProvider('createForms')]
    public function test_a_school_without_a_location_leaves_the_fields_blank(string $form, string $permission): void
    {
        $school = $this->workingSchool();
        $school->forceFill(['country' => null, 'state' => null, 'city' => null])->save();
        $this->authorized_user([$permission], $school);

        Livewire::test($form)
            ->assertSet('country', '')
            ->assertSet('state', '')
            ->assertSet('city', '');
    }

    public function test_a_new_student_is_saved_with_the_school_location(): void
    {
        $school = $this->schoolInChennai();
        $this->authorized_user(['create student', 'read student'], $school);
        $academicLevel = AcademicLevel::query()->where('school_id', $school->id)->first()
            ?? AcademicLevel::factory()->create(['school_id' => $school->id]);
        $section = AcademicCycleSection::factory()->create([
            'school_id' => $school->id,
            'academic_year_id' => current_academic_year_id(),
            'academic_level_id' => $academicLevel->id,
            'status' => AcademicStructureStatus::Active,
        ]);
        $email = 'person1@example.test';

        Livewire::test(CreateStudentForm::class)
            ->set('name', 'Asha Rao')
            ->set('email', $email)
            ->set('academicCycleSectionId', (string) $section->id)
            ->call('save')
            ->assertHasNoErrors();

        $student = User::query()->where('email', $email)->sole();
        $this->assertSame(['India', 'Tamil Nadu', 'Chennai'], [$student->country, $student->state, $student->city]);
    }

    public function test_a_new_teacher_is_saved_with_the_school_location(): void
    {
        $this->authorized_user(['create teacher', 'read teacher'], $this->schoolInChennai());
        $email = 'person2@example.test';

        Livewire::test(CreateTeacherForm::class)
            ->set('name', 'Meena Iyer')
            ->set('email', $email)
            ->call('save')
            ->assertHasNoErrors();

        $teacher = User::query()->where('email', $email)->sole();
        $this->assertSame(['India', 'Tamil Nadu', 'Chennai'], [$teacher->country, $teacher->state, $teacher->city]);
    }

    public function test_staff_can_change_or_clear_the_suggested_location(): void
    {
        $this->authorized_user(['create teacher', 'read teacher'], $this->schoolInChennai());
        $moved = 'person3@example.test';
        $cleared = 'person4@example.test';

        Livewire::test(CreateTeacherForm::class)
            ->set('name', 'Divya Menon')
            ->set('email', $moved)
            ->dispatch('state-updated', state: 'Kerala')
            ->set('city', 'Kochi')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(CreateTeacherForm::class)
            ->set('name', 'Kiran Das')
            ->set('email', $cleared)
            ->dispatch('country-updated', country: '')
            ->dispatch('state-updated', state: '')
            ->set('city', '')
            ->call('save')
            ->assertHasNoErrors();

        $teacher = User::query()->where('email', $moved)->sole();
        $this->assertSame(['India', 'Kerala', 'Kochi'], [$teacher->country, $teacher->state, $teacher->city]);

        $teacher = User::query()->where('email', $cleared)->sole();
        $this->assertSame([null, null, null], [$teacher->country, $teacher->state, $teacher->city]);
    }

    private function schoolInChennai(): School
    {
        $school = $this->workingSchool();
        $school->forceFill(['country' => 'India', 'state' => 'Tamil Nadu', 'city' => 'Chennai', 'postal_code' => '600002'])->save();

        return $school;
    }
}
