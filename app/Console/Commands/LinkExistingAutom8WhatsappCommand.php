<?php

namespace App\Console\Commands;

use App\Actions\Autom8\LinkExistingAutom8Whatsapp;
use App\Models\Organization;
use Illuminate\Console\Command;

class LinkExistingAutom8WhatsappCommand extends Command
{
    protected $signature = 'whatsapp:link-existing {organization : Organization id} {tenant : Autom8 tenant id}';

    protected $description = 'Link an organization to an existing Autom8 WhatsApp tenant without Embedded Signup';

    public function handle(LinkExistingAutom8Whatsapp $link): int
    {
        $organization = Organization::query()->findOrFail((int) $this->argument('organization'));
        $connection = $link->link($organization, (string) $this->argument('tenant'));

        $this->info('Linked organization #'.$organization->id.' to Autom8 tenant '.$connection->autom8_tenant_id.'.');
        $this->line('State: '.$connection->state->label());
        $this->line('Connected only after Autom8 records a real test send and a received webhook.');

        return self::SUCCESS;
    }
}
