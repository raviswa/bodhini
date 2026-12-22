<?php

namespace App\Filesystem;

use App\Services\Storage\DurablePublicFileStore;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnixVisibility\VisibilityConverter;

/**
 * Write public uploads to disk and keep a database copy of each file.
 */
class DurableLocalAdapter extends LocalFilesystemAdapter
{
    public function __construct(
        private string $root,
        private DurablePublicFileStore $store,
        ?VisibilityConverter $visibility = null,
        int $writeFlags = LOCK_EX,
        int $linkHandling = self::DISALLOW_LINKS,
    ) {
        parent::__construct($root, $visibility, $writeFlags, $linkHandling);
    }

    public function fileExists(string $path): bool
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::fileExists($path);
    }

    public function write(string $path, string $contents, Config $config): void
    {
        parent::write($path, $contents, $config);
        $this->store->remember($path, $contents);
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        parent::writeStream($path, $contents, $config);
        $this->store->remember($path, parent::read($path));
    }

    public function read(string $path): string
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::read($path);
    }

    public function readStream(string $path)
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::readStream($path);
    }

    public function delete(string $path): void
    {
        parent::delete($path);
        $this->store->forget($path);
    }

    public function deleteDirectory(string $path): void
    {
        parent::deleteDirectory($path);
        $this->store->forgetDirectory($path);
    }

    public function visibility(string $path): FileAttributes
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::visibility($path);
    }

    public function mimeType(string $path): FileAttributes
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::mimeType($path);
    }

    public function lastModified(string $path): FileAttributes
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::lastModified($path);
    }

    public function fileSize(string $path): FileAttributes
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::fileSize($path);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $this->store->restoreAll($this->root);

        return parent::listContents($path, $deep);
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->store->restoreIfMissing($this->root, $source);
        parent::move($source, $destination, $config);
        $this->store->forget($source);
        $this->store->remember($destination, parent::read($destination));
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->store->restoreIfMissing($this->root, $source);
        parent::copy($source, $destination, $config);
        $this->store->remember($destination, parent::read($destination));
    }

    public function checksum(string $path, Config $config): string
    {
        $this->store->restoreIfMissing($this->root, $path);

        return parent::checksum($path, $config);
    }
}
