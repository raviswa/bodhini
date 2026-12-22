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
            ->set('name', 'Kept learner')
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 150)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasErrors('profilePhoto')
            ->assertSee('The profile picture frame sits outside the photo.');

        $this->assertSame('Kept learner', $student->user->fresh()->name);
        $this->assertNull($student->user->fresh()->profile_photo_path);
    }

    public function test_a_missing_photo_file_asks_for_the_picture_again(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $student->user->forceFill(['profile_photo_path' => 'profile-photos/missing.jpg'])->save();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user->fresh()])
            ->assertSee('The photo file is missing. Upload the picture again.')
            ->assertDontSee('Zoom in');
    }

    public function test_a_phone_sized_photo_under_twelve_megabytes_is_accepted(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('profilePhoto', UploadedFile::fake()->image('phone.jpg', 200, 120)->size(4000))
            ->set('profilePhotoCropX', 0)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 120)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNotNull($student->user->fresh()->profile_photo_path);
    }

    public function test_saving_other_details_leaves_a_framed_photo_alone(): void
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

        $student->user->refresh();
        $path = $student->user->profile_photo_path;
        $original = $student->user->profile_photo_original_path;
        $contents = Storage::disk('public')->get($path);

        Livewire::test(EditStudentForm::class, ['student' => $student->user->fresh()])
            ->set('name', 'Renamed learner')
            ->call('save')
            ->assertHasNoErrors();

        $student->user->refresh();
        $this->assertSame($path, $student->user->profile_photo_path);
        $this->assertSame($original, $student->user->profile_photo_original_path);
        $this->assertSame($contents, Storage::disk('public')->get($path));
        $this->assertSame('Renamed learner', $student->user->name);
        $this->assertSame(Storage::disk('public')->url($path), $student->user->profile_photo_url);
    }

    public function test_an_existing_framed_photo_stays_available_when_the_original_file_is_gone(): void
    {
        Storage::fake('public');
        $student = StudentRecord::factory()->create();
        $path = UploadedFile::fake()->image('child.jpg', 120, 120)->store('profile-photos', 'public');
        $student->user->forceFill([
            'profile_photo_path' => $path,
            'profile_photo_original_path' => 'profile-photos/originals/missing.jpg',
        ])->save();
        $this->authorized_user(['update student']);

        $student->user->refresh();
        $this->assertTrue($student->user->hasProfilePhotoFile());
        $this->assertSame(Storage::disk('public')->url($path), $student->user->profile_photo_url);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->assertSee('Zoom in')
            ->assertDontSee('The photo file is missing. Upload the picture again.')
            ->set('name', 'Renamed learner')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($path, $student->user->fresh()->profile_photo_path);
        $this->assertTrue(Storage::disk('public')->exists($path));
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
