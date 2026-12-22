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
     * Whether this save should write a new framed photo.
     *
     * An unchanged frame leaves the picture already on file alone.
     *
     * @param  array{x: int, y: int, size: int, rotation?: int}|null  $crop
     */
    public function needsSave(User $user, ?UploadedFile $photo, ?array $crop): bool
    {
        if ($photo !== null) {
            return true;
        }

        if ($crop === null) {
            return false;
        }

        return !$this->cropMatchesStored($user, $crop);
    }

    /**
     * @param  array{x: int, y: int, size: int, rotation?: int}|null  $crop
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
            throw ValidationException::withMessages([
                'profilePhoto' => 'The photo file is missing. Upload the picture again.',
            ]);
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
     * @param  array{x: int, y: int, size: int, rotation?: int}|null  $crop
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
            $path = $user->storedProfilePhotoPath(preferOriginal: true);

            if ($path === null) {
                throw ValidationException::withMessages([
                    'profilePhoto' => 'The photo file is missing. Upload the picture again.',
                ]);
            }

            $contents = (string) Storage::disk($this->disk())->get($path);
            $extension = $this->extensionOf($path);
        }

        $image = $this->rotatedImage($this->readImage($contents, $extension), $crop['rotation'] ?? 0);
        $this->resolvedCrop($crop, imagesx($image), imagesy($image));
        imagedestroy($image);
    }

    /**
     * @param  array{x: int, y: int, size: int, rotation?: int}|null  $crop
     * @return array{contents: string, extension: string, crop: array{x: int, y: int, size: int, rotation: int}}
     *
     * @throws ValidationException
     */
    private function framedPhoto(string $contents, string $extension, ?array $crop): array
    {
        $image = $this->rotatedImage($this->readImage($contents, $extension), $crop['rotation'] ?? 0);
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

    /**
     * Turn the photo clockwise by the chosen angle before the square is cut.
     *
     * @throws ValidationException
     */
    private function rotatedImage(GdImage $image, int $degrees): GdImage
    {
        $degrees = $this->normalizedRotation($degrees);

        if ($degrees === 0) {
            return $image;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        $background = imagecolorallocatealpha($image, 255, 255, 255, 127);
        $rotated = imagerotate($image, -$degrees, $background === false ? 0 : $background);

        if (!$rotated instanceof GdImage) {
            imagedestroy($image);

            throw ValidationException::withMessages([
                'profilePhoto' => 'The profile picture could not be rotated.',
            ]);
        }

        imagedestroy($image);
        imagealphablending($rotated, false);
        imagesavealpha($rotated, true);

        return $rotated;
    }

    private function normalizedRotation(int $degrees): int
    {
        $degrees %= 360;

        if ($degrees > 180) {
            $degrees -= 360;
        }

        if ($degrees < -180) {
            $degrees += 360;
        }

        return $degrees;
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
     * @param  array{x: int, y: int, size: int, rotation?: int}|null  $crop
     * @return array{x: int, y: int, size: int, rotation: int}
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
                'rotation' => 0,
            ];
        }

        $x = $crop['x'];
        $y = $crop['y'];
        $size = $crop['size'];
        $rotation = $this->normalizedRotation((int) ($crop['rotation'] ?? 0));

        if ($size < 1 || $x < -2 || $y < -2 || $x + $size > $width + 2 || $y + $size > $height + 2) {
            throw ValidationException::withMessages([
                'profilePhoto' => 'The profile picture frame sits outside the photo.',
            ]);
        }

        $size = min($size, $width, $height);
        $x = min(max(0, $x), max(0, $width - $size));
        $y = min(max(0, $y), max(0, $height - $size));

        return ['x' => $x, 'y' => $y, 'size' => $size, 'rotation' => $rotation];
    }

    /**
     * @param  array{x: int, y: int, size: int, rotation?: int}  $crop
     */
    private function cropMatchesStored(User $user, array $crop): bool
    {
        $stored = $user->profile_photo_crop;

        if (!is_array($stored) || !isset($stored['x'], $stored['y'], $stored['size'])) {
            return false;
        }

        return (int) $stored['x'] === $crop['x']
            && (int) $stored['y'] === $crop['y']
            && (int) $stored['size'] === $crop['size']
            && (int) ($stored['rotation'] ?? 0) === (int) ($crop['rotation'] ?? 0);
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
