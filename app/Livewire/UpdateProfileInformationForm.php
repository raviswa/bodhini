<?php

namespace App\Livewire;

use App\Actions\Identity\SaveProfilePhoto;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm as JetstreamUpdateProfileInformationForm;

/**
 * Let the signed-in person frame their own photo the same way the office does.
 */
class UpdateProfileInformationForm extends JetstreamUpdateProfileInformationForm
{
    private SaveProfilePhoto $saveProfilePhoto;

    public ?int $profilePhotoCropX = null;

    public ?int $profilePhotoCropY = null;

    public ?int $profilePhotoCropSize = null;

    public int $profilePhotoCropRotation = 0;

    public function boot(SaveProfilePhoto $saveProfilePhoto): void
    {
        $this->saveProfilePhoto = $saveProfilePhoto;
    }

    public function mount(): void
    {
        parent::mount();

        $this->fillCropFromUser();
    }

    /**
     * @return RedirectResponse|null
     */
    public function updateProfileInformation(UpdatesUserProfileInformation $updater)
    {
        $this->resetErrorBag();
        $this->validatePhotoFrame();

        $user = Auth::user();

        if (!$user instanceof User) {
            abort(403);
        }

        $photo = $this->photo instanceof UploadedFile ? $this->photo : null;
        $crop = $this->profilePhotoCrop();

        $updater->update($user, $this->state);

        try {
            $this->framePhoto($user->fresh() ?? $user, $photo, $crop);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key === 'profilePhoto' ? 'photo' : $key, $message);
                }
            }

            return null;
        }

        if ($photo !== null) {
            return redirect()->route('profile.show');
        }

        $this->fillCropFromUser();
        $this->dispatch('saved');
        $this->dispatch('refresh-navigation-menu');

        return null;
    }

    public function deleteProfilePhoto(): void
    {
        parent::deleteProfilePhoto();

        $this->photo = null;
        $this->profilePhotoCropX = null;
        $this->profilePhotoCropY = null;
        $this->profilePhotoCropSize = null;
        $this->profilePhotoCropRotation = 0;
    }

    public function render()
    {
        return view('profile.update-profile-information-form');
    }

    private function validatePhotoFrame(): void
    {
        $this->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:12288'],
            'profilePhotoCropX' => ['nullable', 'integer', 'min:0'],
            'profilePhotoCropY' => ['nullable', 'integer', 'min:0'],
            'profilePhotoCropSize' => ['nullable', 'integer', 'min:1'],
            'profilePhotoCropRotation' => ['integer', 'between:-180,180'],
        ], [], [
            'photo' => 'profile picture',
            'profilePhotoCropX' => 'profile picture frame',
            'profilePhotoCropY' => 'profile picture frame',
            'profilePhotoCropSize' => 'profile picture frame',
            'profilePhotoCropRotation' => 'profile picture angle',
        ]);
    }

    /**
     * @param  array{x: int, y: int, size: int, rotation: int}|null  $crop
     */
    private function framePhoto(User $user, ?UploadedFile $photo, ?array $crop): void
    {
        if (!$this->saveProfilePhoto->needsSave($user, $photo, $crop)) {
            return;
        }

        $this->saveProfilePhoto->save($user, $photo, $crop);
    }

    /**
     * @return array{x: int, y: int, size: int, rotation: int}|null
     */
    private function profilePhotoCrop(): ?array
    {
        if ($this->profilePhotoCropX === null || $this->profilePhotoCropY === null || $this->profilePhotoCropSize === null) {
            return null;
        }

        return [
            'x' => $this->profilePhotoCropX,
            'y' => $this->profilePhotoCropY,
            'size' => $this->profilePhotoCropSize,
            'rotation' => $this->profilePhotoCropRotation,
        ];
    }

    private function fillCropFromUser(): void
    {
        $user = Auth::user();
        $crop = $user instanceof User ? $user->fresh()?->profile_photo_crop : null;

        $this->profilePhotoCropX = isset($crop['x']) ? (int) $crop['x'] : null;
        $this->profilePhotoCropY = isset($crop['y']) ? (int) $crop['y'] : null;
        $this->profilePhotoCropSize = isset($crop['size']) ? (int) $crop['size'] : null;
        $this->profilePhotoCropRotation = isset($crop['rotation']) ? (int) $crop['rotation'] : 0;
    }
}
