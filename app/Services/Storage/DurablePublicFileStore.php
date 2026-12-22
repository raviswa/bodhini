<?php

namespace App\Services\Storage;

use App\Models\DurablePublicFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Keep a copy of each public upload in the database.
 *
 * The public disk sits on the container filesystem. A deploy replaces that
 * disk, so the database copy is what puts the photos and logos back.
 */
class DurablePublicFileStore
{
    public function remember(string $path, string $contents): void
    {
        if (!$this->shouldKeep($path) || !$this->ready()) {
            return;
        }

        DurablePublicFile::query()->updateOrCreate(
            ['path' => $path],
            ['contents' => $contents],
        );
    }

    public function restoreIfMissing(string $root, string $path): void
    {
        if (!$this->shouldKeep($path) || !$this->ready()) {
            return;
        }

        $fullPath = $this->fullPath($root, $path);

        if (is_file($fullPath)) {
            return;
        }

        $stored = DurablePublicFile::query()->where('path', $path)->first();

        if ($stored === null) {
            return;
        }

        File::ensureDirectoryExists(dirname($fullPath));
        File::put($fullPath, $stored->contents);
    }

    public function forget(string $path): void
    {
        if (!$this->shouldKeep($path) || !$this->ready()) {
            return;
        }

        DurablePublicFile::query()->where('path', $path)->delete();
    }

    public function forgetDirectory(string $directory): void
    {
        if (!$this->ready()) {
            return;
        }

        $prefix = trim($directory, '/');

        DurablePublicFile::query()
            ->where(function (Builder $query) use ($prefix): void {
                $query->where('path', $prefix)
                    ->orWhere('path', 'like', $prefix.'/%');
            })
            ->delete();
    }

    public function archiveDirectory(string $root): int
    {
        if (!$this->ready() || !is_dir($root)) {
            return 0;
        }

        $archived = 0;

        foreach (File::allFiles($root) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());

            if (!$this->shouldKeep($path)) {
                continue;
            }

            $this->remember($path, (string) File::get($file->getPathname()));
            $archived++;
        }

        return $archived;
    }

    public function restoreAll(string $root): int
    {
        if (!$this->ready()) {
            return 0;
        }

        $restored = 0;

        foreach (DurablePublicFile::query()->orderBy('id')->cursor() as $stored) {
            $fullPath = $this->fullPath($root, $stored->path);

            if (is_file($fullPath)) {
                continue;
            }

            File::ensureDirectoryExists(dirname($fullPath));
            File::put($fullPath, $stored->contents);
            $restored++;
        }

        return $restored;
    }

    private function ready(): bool
    {
        return Schema::hasTable('durable_public_files');
    }

    private function shouldKeep(string $path): bool
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        return $path !== '' && $path !== '.gitignore' && !str_starts_with($path, 'lost+found');
    }

    private function fullPath(string $root, string $path): string
    {
        return rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
    }
}
