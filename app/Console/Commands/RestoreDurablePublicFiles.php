<?php

namespace App\Console\Commands;

use App\Services\Storage\DurablePublicFileStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('skuul:restore-public-files')]
#[Description('Copy public uploads back onto disk from the database, and keep any files still on disk')]
class RestoreDurablePublicFiles extends Command
{
    public function handle(DurablePublicFileStore $store): int
    {
        $root = (string) config('filesystems.disks.public.root');

        $archived = $store->archiveDirectory($root);
        $restored = $store->restoreAll($root);

        $this->info("Kept {$archived} public files and restored {$restored} missing files.");

        return self::SUCCESS;
    }
}
