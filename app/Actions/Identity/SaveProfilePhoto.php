<?php

namespace App\Actions\Identity;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keep the uploaded photo and store the square the office framed.
 *
 * Lists and ID cards show the framed file. The original stays so the photo
 * can be zoomed or moved again later.
 */
class SaveProfilePhoto
{
    private const int MAX_EDGE = 800;

    /**
     * @param  array{x: int, y: int, size: int}|null  $crop
     *
     * @throws ValidationException
     */
    public function save(User $user, ?UploadedFile $photo, ?array $crop): void
    {
        $this->ensureCropFits($user, $photo, $crop);

        $disk = $this->disk();
        $previousOriginal = $user->profile_photo_original_path;
        $previousDisplay = $user->profile_photo_path;

        if ($photo !== null) {
            $originalPath = $photo->storePublicly('profile-photos/originals', ['disk' => $disk]);
        } elseif (is_string($previousOriginal) && Storage::disk($disk)->exists($previousOriginal)) {
            $originalPath = $previousOriginal;
        } elseif (is_string($previousDisplay) && Storage::disk($disk)->exists($previousDisplay)) {
            $originalPath = 'profile-photos/originals/'.Str::random(40).'.'.$this->extensionOf($previousDisplay);
            Storage::disk($disk)->copy($previousDisplay, $originalPath);
        } else {
            return;
        }

        if (!is_string($originalPath) || $originalPath === '') {
            throw ValidationException::withMessages([
                'profilePhoto' => 'The profile picture could not be stored.',
            ]);
        }

        $framed = $this->framedPhoto((string) Storage::disk($disk)->get($originalPath), $this->extensionOf($originalPath), $crop);
        $displayPath = 'profile-photos/'.Str::random(40).'.'.$framed['extension'];
        Storage::disk($disk)->put($displayPath, $framed['contents'], 'public');

        $user->forceFill([
            'profile_photo_path' => $displayPath,
            'profile_photo_original_path' => $originalPath,
            'profile_photo_crop' => $framed['crop'],
        ])->save();

        $this->deleteIfUnused($disk, $previousDisplay, [$displayPath, $originalPath]);
        $this->deleteIfUnused($disk, $previousOriginal, [$displayPath, $originalPath]);
    }

    /**
     * Refuse a frame that sits outside the photo, before anything is written.
     *
     * @param  array{x: int, y: int, size: int}|null  $crop
     *
     * @throws ValidationException
     */
    public function ensureCropFits(User $user, ?UploadedFile $photo, ?array $crop): void
    {
        if ($crop === null) {
            return;
        }

        if ($photo !== null) {
            $contents = (string) file_get_contents($photo->getRealPath());
            $extension = $this->extensionOf($photo->getClientOriginalName());
        } else {
            $path = $user->profile_photo_original_path ?: $user->profile_photo_path;

            if (!is_string($path) || !Storage::disk($this->disk())->exists($path)) {
                return;
            }

            $contents = (string) Storage::disk($this->disk())->get($path);
            $extension = $this->extensionOf($path);
        }

        $image = $this->readImage($contents, $extension);
        $this->resolvedCrop($crop, imagesx($image), imagesy($image));
        imagedestroy($image);
    }

    /**
     * @param  array{x: int, y: int, size: int}|null  $crop
     * @return array{contents: string, extension: string, crop: array{x: int, y: int, size: int}}
     *
     * @throws ValidationException
     */
    private function framedPhoto(string $contents, string $extension, ?array $crop): array
    {
        $image = $this->readImage($contents, $extension);
        $width = imagesx($image);
        $height = imagesy($image);
        $crop = $this->resolvedCrop($crop, $width, $height);

        $edge = min(self::MAX_EDGE, $crop['size']);
        $framed = imagecreatetruecolor($edge, $edge);

        if ($framed === false) {
            imagedestroy($image);

            throw ValidationException::withMessages([
                'profilePhoto' => 'The profile picture could not be framed.',
            ]);
        }

        imagealphablending($framed, false);
        imagesavealpha($framed, true);
        $transparent = imagecolorallocatealpha($framed, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($framed, 0, 0, $edge, $edge, $transparent);
        }

        imagecopyresampled(
            $framed,
            $image,
            0,
            0,
            $crop['x'],
            $crop['y'],
            $edge,
            $edge,
            $crop['size'],
            $crop['size'],
        );

        $outputExtension = $extension === 'png' ? 'png' : 'jpg';
        ob_start();
        if ($outputExtension === 'png') {
            imagepng($framed, null, 6);
        } else {
            imagejpeg($framed, null, 88);
        }
        $framedContents = (string) ob_get_clean();

        imagedestroy($image);
        imagedestroy($framed);

        return [
            'contents' => $framedContents,
            'extension' => $outputExtension,
            'crop' => $crop,
        ];
    }

    /**
     * @throws ValidationException
     */
    private function readImage(string $contents, string $extension): GdImage
    {
        $image = @imagecreatefromstring($contents);

        if (!$image instanceof GdImage) {
            throw ValidationException::withMessages([
                'profilePhoto' => 'The profile picture could not be read.',
            ]);
        }

        return $this->orientJpeg($image, $contents, $extension);
    }

    private function orientJpeg(GdImage $image, string $contents, string $extension): GdImage
    {
        if (!function_exists('exif_read_data') || $extension === 'png') {
            return $image;
        }

        $temporary = tempnam(sys_get_temp_dir(), 'photo');

        if ($temporary === false) {
            return $image;
        }

        file_put_contents($temporary, $contents);
        $orientation = (int) (@exif_read_data($temporary)['Orientation'] ?? 1);
        @unlink($temporary);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if ($rotated instanceof GdImage && $rotated !== $image) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * @param  array{x: int, y: int, size: int}|null  $crop
     * @return array{x: int, y: int, size: int}
     *
     * @throws ValidationException
     */
    private function resolvedCrop(?array $crop, int $width, int $height): array
    {
        if ($crop === null) {
            $size = min($width, $height);

            return [
                'x' => intdiv($width - $size, 2),
                'y' => intdiv($height - $size, 2),
                'size' => $size,
            ];
        }

        $x = $crop['x'];
        $y = $crop['y'];
        $size = $crop['size'];

        if ($size < 1 || $x < 0 || $y < 0 || $x + $size > $width || $y + $size > $height) {
            throw ValidationException::withMessages([
                'profilePhoto' => 'The profile picture frame sits outside the photo.',
            ]);
        }

        return ['x' => $x, 'y' => $y, 'size' => $size];
    }

    /**
     * @param  array<int, string|null>  $keep
     */
    private function deleteIfUnused(string $disk, ?string $path, array $keep): void
    {
        if ($path === null || in_array($path, $keep, true)) {
            return;
        }

        Storage::disk($disk)->delete($path);
    }

    private function extensionOf(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $extension === 'png' ? 'png' : 'jpg';
    }

    private function disk(): string
    {
        return (string) config('jetstream.profile_photo_disk', 'public');
    }
}
