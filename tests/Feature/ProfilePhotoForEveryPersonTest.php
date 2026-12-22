<?php

namespace Tests\Feature;

use App\Livewire\CreateAdminForm;
use App\Livewire\CreateParentForm;
use App\Livewire\CreateTeacherForm;
use App\Livewire\EditAdminForm;
use App\Livewire\EditParentForm;
use App\Livewire\EditTeacherForm;
use App\Livewire\UpdateProfileInformationForm;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilePhotoForEveryPersonTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_the_teacher_edit_form_offers_zoom_when_a_photo_is_on_file(): void
    {
        $teacher = $this->personWithPhoto('teacher');
        $this->authorized_user(['update teacher']);

        Livewire::test(EditTeacherForm::class, ['teacher' => $teacher])
            ->assertSee('Zoom in')
            ->assertSee('Rotate left')
            ->assertSee('degrees');
    }

    public function test_the_admin_edit_form_offers_zoom_when_a_photo_is_on_file(): void
    {
        $admin = $this->personWithPhoto('admin');
        $this->authorized_user(['update admin']);

        Livewire::test(EditAdminForm::class, ['admin' => $admin])
            ->assertSee('Zoom in')
            ->assertSee('Rotate left')
            ->assertSee('degrees');
    }

    public function test_the_parent_edit_form_offers_zoom_when_a_photo_is_on_file(): void
    {
        $parent = $this->personWithPhoto('parent');
        $this->authorized_user(['update parent']);

        Livewire::test(EditParentForm::class, ['parent' => $parent])
            ->assertSee('Zoom in')
            ->assertSee('Rotate left')
            ->assertSee('degrees');
    }

    public function test_create_forms_offer_zoom_after_a_photo_is_chosen(): void
    {
        Storage::fake('public');
        $this->authorized_user(['create teacher', 'create admin', 'create parent']);

        Livewire::test(CreateTeacherForm::class)
            ->set('profilePhoto', $this->twoTonePhoto())
            ->assertSee('Zoom in');

        Livewire::test(CreateAdminForm::class)
            ->set('profilePhoto', $this->twoTonePhoto())
            ->assertSee('Zoom in');

        Livewire::test(CreateParentForm::class)
            ->set('profilePhoto', $this->twoTonePhoto())
            ->assertSee('Zoom in');
    }

    public function test_an_admin_photo_is_framed_from_the_chosen_crop(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->authorized_user(['update admin']);

        Livewire::test(EditAdminForm::class, ['admin' => $admin])
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 100)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFramedBlueSquare($admin->fresh());
    }

    public function test_a_parent_photo_is_framed_from_the_chosen_crop(): void
    {
        Storage::fake('public');
        $parent = User::factory()->create();
        $parent->assignRole('parent');
        $this->authorized_user(['update parent']);

        Livewire::test(EditParentForm::class, ['parent' => $parent])
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 100)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFramedBlueSquare($parent->fresh());
    }

    public function test_saving_other_teacher_details_leaves_a_framed_photo_alone(): void
    {
        Storage::fake('public');
        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');
        $this->authorized_user(['update teacher']);

        Livewire::test(EditTeacherForm::class, ['teacher' => $teacher])
            ->set('designation', 'teacher')
            ->set('profilePhoto', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 0)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('save')
            ->assertHasNoErrors();

        $teacher->refresh();
        $path = $teacher->profile_photo_path;
        $contents = Storage::disk('public')->get($path);

        Livewire::test(EditTeacherForm::class, ['teacher' => $teacher->fresh()])
            ->set('name', 'Renamed teacher')
            ->set('designation', 'teacher')
            ->call('save')
            ->assertHasNoErrors();

        $teacher->refresh();
        $this->assertSame($path, $teacher->profile_photo_path);
        $this->assertSame($contents, Storage::disk('public')->get($path));
        $this->assertSame('Renamed teacher', $teacher->name);
    }

    public function test_the_profile_page_offers_zoom_when_a_photo_is_on_file(): void
    {
        $user = $this->personWithPhoto();
        $this->actingAs($user);

        Livewire::test(UpdateProfileInformationForm::class)
            ->assertSee('Zoom in')
            ->assertSee('Rotate left')
            ->assertSee('degrees');
    }

    public function test_a_profile_photo_is_framed_from_the_chosen_crop(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state.gender', 'Female')
            ->set('photo', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 100)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('updateProfileInformation')
            ->assertHasNoErrors()
            ->assertRedirect(route('profile.show'));

        $this->assertFramedBlueSquare($user->fresh());
    }

    public function test_saving_other_profile_details_leaves_a_framed_photo_alone(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state.gender', 'Female')
            ->set('photo', $this->twoTonePhoto())
            ->set('profilePhotoCropX', 0)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 100)
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $user->refresh();
        $path = $user->profile_photo_path;
        $contents = Storage::disk('public')->get($path);

        $this->actingAs($user->fresh());

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state.name', 'Renamed person')
            ->set('state.gender', 'Female')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame($path, $user->profile_photo_path);
        $this->assertSame($contents, Storage::disk('public')->get($path));
        $this->assertSame('Renamed person', $user->name);
    }

    private function personWithPhoto(?string $role = null): User
    {
        Storage::fake('public');
        $person = User::factory()->create();

        if ($role !== null) {
            $person->assignRole($role);
        }

        $path = UploadedFile::fake()->image('person.jpg', 200, 120)->store('profile-photos', 'public');
        $person->forceFill(['profile_photo_path' => $path])->save();

        return $person->fresh();
    }

    private function assertFramedBlueSquare(?User $person): void
    {
        $this->assertNotNull($person);
        $this->assertSame(['x' => 100, 'y' => 0, 'size' => 100, 'rotation' => 0], $person->profile_photo_crop);

        $framed = imagecreatefromstring((string) Storage::disk('public')->get($person->profile_photo_path));
        $this->assertNotFalse($framed);
        $this->assertSame(100, imagesx($framed));
        $this->assertSame(100, imagesy($framed));

        $rgb = imagecolorat($framed, 10, 10);
        $this->assertSame([0, 0, 255], [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF]);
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
}
