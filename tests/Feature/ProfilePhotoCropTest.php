<?php

namespace Tests\Feature;

use App\Livewire\EditStudentForm;
use App\Livewire\EditTeacherForm;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilePhotoCropTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_the_student_edit_form_offers_zoom_when_a_photo_is_on_file(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $path = UploadedFile::fake()->image('child.jpg', 200, 120)->store('profile-photos', 'public');
        $student->user->forceFill(['profile_photo_path' => $path])->save();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user->fresh()])
            ->assertSee('Zoom in')
            ->assertSee('Zoom out')
            ->assertSee('Drag to reposition')
            ->assertSee('Pinch, scroll, or use the buttons to zoom')
            ->assertSee('Rotate left')
            ->assertSee('Rotate right')
            ->assertSee('degrees');
    }

    public function test_a_student_photo_is_framed_from_the_chosen_crop(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 100)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('students.show', $student->user));

        $student->user->refresh();
        $this->assertNotNull($student->user->profile_photo_original_path);
        $this->assertSame(['x' => 100, 'y' => 0, 'size' => 100, 'rotation' => 0], $student->user->profile_photo_crop);
        $this->assertTrue(Storage::disk('public')->exists($student->user->profile_photo_path));
        $this->assertTrue(Storage::disk('public')->exists($student->user->profile_photo_original_path));

        $framed = imagecreatefromstring((string) Storage::disk('public')->get($student->user->profile_photo_path));
        $this->assertNotFalse($framed);
        $this->assertSame(100, imagesx($framed));
        $this->assertSame(100, imagesy($framed));
        $this->assertSame([0, 0, 255], $this->pixel($framed, 10, 10));
    }

    public function test_a_saved_student_photo_can_be_reframed_from_the_original(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 0)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasNoErrors();

        $original = $student->user->fresh()->profile_photo_original_path;

        Livewire::test(EditStudentForm::class, ['student' => $student->user->fresh()])
            ->set('profilePhotoCropX', 100)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasNoErrors();

        $student->user->refresh();
        $this->assertSame($original, $student->user->profile_photo_original_path);
        $framed = imagecreatefromstring((string) Storage::disk('public')->get($student->user->profile_photo_path));
        $this->assertNotFalse($framed);
        $this->assertSame([0, 0, 255], $this->pixel($framed, 10, 10));
    }

    public function test_a_staff_photo_is_framed_from_the_chosen_crop(): void
    {
        Storage::fake('public');
        $person = User::factory()->create();
        $person->assignRole('teacher');
        $this->authorized_user(['update teacher']);

        Livewire::test(EditTeacherForm::class, ['teacher' => $person])
            ->assertSee('Profile picture')
            ->set('designation', 'teacher')
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 100)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasNoErrors();

        $person->refresh();
        $framed = imagecreatefromstring((string) Storage::disk('public')->get($person->profile_photo_path));
        $this->assertNotFalse($framed);
        $this->assertSame([0, 0, 255], $this->pixel($framed, 10, 10));
    }

    public function test_a_student_photo_can_be_rotated_by_degrees(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 0)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->set('profilePhotoCropRotation', 90)
            ->call('save')
            ->assertHasNoErrors();

        $student->user->refresh();
        $this->assertSame(['x' => 0, 'y' => 0, 'size' => 100, 'rotation' => 90], $student->user->profile_photo_crop);

        $framed = imagecreatefromstring((string) Storage::disk('public')->get($student->user->profile_photo_path));
        $this->assertNotFalse($framed);
        $this->assertSame(100, imagesx($framed));
        $this->assertSame(100, imagesy($framed));
        $this->assertSame([255, 0, 0], $this->pixel($framed, 10, 10));
    }

    public function test_a_fine_rotation_still_saves_a_square_photo(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 20)
            ->set('profilePhotoCropY', 20)
            ->set('profilePhotoCropSize', 80)
            ->set('profilePhotoCropRotation', 15)
            ->call('save')
            ->assertHasNoErrors();

        $student->user->refresh();
        $this->assertSame(15, $student->user->profile_photo_crop['rotation']);

        $framed = imagecreatefromstring((string) Storage::disk('public')->get($student->user->profile_photo_path));
        $this->assertNotFalse($framed);
        $this->assertSame(imagesx($framed), imagesy($framed));
    }

    public function test_a_crop_outside_the_photo_is_refused(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 150)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasErrors('profilePhoto');

        $this->assertNull($student->user->fresh()->profile_photo_path);
    }

    public function test_saving_other_details_leaves_an_unframed_photo_alone(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $path = UploadedFile::fake()->image('child.jpg', 200, 120)->store('profile-photos', 'public');
        $student->user->forceFill(['profile_photo_path' => $path])->save();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user->fresh()])
            ->set('name', 'Renamed learner')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($path, $student->user->fresh()->profile_photo_path);
        $this->assertSame('Renamed learner', $student->user->fresh()->name);
    }

    private function twoTonePhoto(): UploadedFile
    {
        $image = imagecreatetruecolor(200, 100);
        $red = imagecolorallocate($image, 255, 0, 0);
        $blue = imagecolorallocate($image, 0, 0, 255);
        imagefilledrectangle($image, 0, 0, 99, 99, $red);
        imagefilledrectangle($image, 100, 0, 199, 99, $blue);

        ob_start();
        imagepng($image);
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        return UploadedFile::fake()->createWithContent('two-tone.png', $contents);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function pixel(\GdImage $image, int $x, int $y): array
    {
        $rgb = imagecolorat($image, $x, $y);

        return [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF];
    }
}
