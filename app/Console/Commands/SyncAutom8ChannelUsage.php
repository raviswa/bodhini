<?php

namespace App\Console\Commands;

use App\Actions\Autom8\SyncAutom8ChannelUsage as SyncAutom8ChannelUsageAction;
use App\Models\Organization;
use Illuminate\Console\Command;

class SyncAutom8ChannelUsage extends Command
{
    protected $signature = 'autom8:sync-usage {organization? : Organization id}';

    protected $description = 'Pull Autom8 partner usage snapshots for organization channels';

    public function handle(SyncAutom8ChannelUsageAction $sync): int
    {
        $organizationId = $this->argument('organization');

        $organizations = $organizationId !== null
            ? Organization::query()->whereKey($organizationId)->get()
            : Organization::query()->whereHas('whatsappChannels')->get();

        $total = 0;

        foreach ($organizations as $organization) {
            $count = $sync->syncOrganization($organization);
            $total += $count;
            $this->line("Synced {$count} channel(s) for organization #{$organization->id}");
        }

        $this->info("Finished. {$total} channel sync(s).");

        return self::SUCCESS;
    }
}
