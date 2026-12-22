<?php

namespace Tests\Feature;

use App\Livewire\EditStudentForm;
use App\Models\DurablePublicFile;
use App\Models\StudentRecord;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DurablePublicFileTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_public_upload_is_kept_when_the_disk_file_disappears(): void
    {
        $path = 'profile-photos/kept-child.jpg';
        Storage::disk('public')->put($path, 'photo-bytes');

        $this->assertTrue(DurablePublicFile::query()->where('path', $path)->exists());

        $this->wipePublicDiskFile($path);

        $this->assertFalse(is_file(storage_path('app/public/'.$path)));
        $this->assertTrue(Storage::disk('public')->exists($path));
        $this->assertSame('photo-bytes', Storage::disk('public')->get($path));
    }

    public function test_a_student_photo_returns_after_the_public_disk_is_wiped(): void
    {
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('profilePhoto', UploadedFile::fake()->image('child.jpg', 200, 120))
            ->set('profilePhotoCropX', 0)
            ->set('profilePhotoCropY', 0)
            ->set('profilePhotoCropSize', 120)
            ->call('save')
            ->assertHasNoErrors();

        $student->user->refresh();
        $path = $student->user->profile_photo_path;
        $original = $student->user->profile_photo_original_path;

        $this->assertNotNull($path);
        $this->assertNotNull($original);

        $this->wipePublicDiskFile($path);
        $this->wipePublicDiskFile($original);

        $this->artisan('skuul:restore-public-files')->assertSuccessful();

        $student->user->refresh();
        $this->assertTrue($student->user->hasProfilePhotoFile());
        $this->assertSame(Storage::disk('public')->url($path), $student->user->profile_photo_url);
        $this->assertTrue(Storage::disk('public')->exists($original));
    }

    public function test_a_school_logo_returns_after_the_public_disk_is_wiped(): void
    {
        $school = $this->workingSchool();
        $path = UploadedFile::fake()->image('logo.png')->store('schools', 'public');
        $school->update(['logo_path' => $path]);

        $this->wipePublicDiskFile($path);

        $this->assertTrue(Storage::disk('public')->exists($path));
        $this->assertSame(Storage::url($path), $school->fresh()->logo_url);
    }

    public function test_deleting_a_public_file_also_removes_the_kept_copy(): void
    {
        $path = 'profile-photos/removed-child.jpg';
        Storage::disk('public')->put($path, 'photo-bytes');

        Storage::disk('public')->delete($path);

        $this->assertFalse(DurablePublicFile::query()->where('path', $path)->exists());
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    public function test_a_missing_photo_without_a_kept_copy_stays_missing(): void
    {
        $student = StudentRecord::factory()->create();
        $student->user->forceFill(['profile_photo_path' => 'profile-photos/never-kept.jpg'])->save();

        $this->assertFalse($student->user->fresh()->hasProfilePhotoFile());
        $this->assertSame($student->user->defaultProfilePhotoUrl(), $student->user->fresh()->profile_photo_url);
    }

    private function wipePublicDiskFile(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $fullPath = storage_path('app/public/'.$path);

        if (is_file($fullPath)) {
            File::delete($fullPath);
        }
    }

    protected function tearDown(): void
    {
        foreach (['profile-photos', 'schools'] as $directory) {
            if (Storage::disk('public')->directoryExists($directory)) {
                Storage::disk('public')->deleteDirectory($directory);
            }
        }

        parent::tearDown();
    }
}
