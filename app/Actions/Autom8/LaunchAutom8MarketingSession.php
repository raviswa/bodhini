<?php

namespace App\Actions\Autom8;

use App\Contracts\Autom8\Autom8Client;
use App\Models\MarketingLaunchAudit;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8MarketingSessionResult;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LaunchAutom8MarketingSession
{
    public function __construct(
        private Autom8Client $client,
        private SyncAutom8MarketingAudience $syncAudience,
    ) {}

    public function launch(
        Organization $organization,
        TenantWhatsappChannel $channel,
        School $school,
        User $admin,
    ): Autom8MarketingSessionResult {
        if (!$channel->marketing_module_enabled) {
            throw new InvalidArgumentException('Marketing module is not enabled for this channel.');
        }

        $audience = $this->syncAudience->sync($organization, $channel, $school);

        if ($audience->last_contact_count < 1) {
            throw new InvalidArgumentException('No marketing-opted-in guardians to attach.');
        }

        $body = json_encode([
            'channel_id' => (string) $channel->autom8_channel_id,
            'audience_id' => $audience->audience_ulid,
        ], JSON_THROW_ON_ERROR);

        $session = $this->client->createMarketingSession(
            (string) $channel->api_key,
            $body,
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        MarketingLaunchAudit::query()->create([
            'organization_id' => $organization->id,
            'tenant_whatsapp_channel_id' => $channel->id,
            'user_id' => $admin->id,
            'audience_ulid' => $audience->audience_ulid,
            'audience_size' => $audience->last_contact_count,
            'launched_at' => now(),
        ]);

        return $session;
    }
}
