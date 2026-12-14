<?php

namespace App\Actions\Autom8;

use App\Contracts\Autom8\Autom8Client;
use App\Models\Autom8MarketingAudience;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8MarketingAudienceContactBuilder;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SyncAutom8MarketingAudience
{
    public function __construct(
        private Autom8Client $client,
        private Autom8MarketingAudienceContactBuilder $contactBuilder,
    ) {}

    public function sync(
        Organization $organization,
        TenantWhatsappChannel $channel,
        School $school,
        string $audienceName = 'Campus marketing guardians',
    ): Autom8MarketingAudience {
        if (!$channel->canSendMessages()) {
            throw new InvalidArgumentException('WhatsApp channel cannot sync audiences.');
        }

        $contacts = $this->contactBuilder->buildForCampus($organization, $school);

        if (count($contacts) > 5000) {
            throw new InvalidArgumentException('Audience exceeds 5,000 contacts.');
        }

        $audience = Autom8MarketingAudience::query()->firstOrCreate(
            [
                'tenant_whatsapp_channel_id' => $channel->id,
                'name' => $audienceName,
            ],
            [
                'organization_id' => $organization->id,
                'campus_key' => $channel->campus_key,
                'audience_ulid' => (string) Str::ulid(),
            ],
        );

        $body = json_encode([
            'channel_id' => (string) $channel->autom8_channel_id,
            'contacts' => $contacts,
        ], JSON_THROW_ON_ERROR);

        $result = $this->client->replaceAudience(
            (string) $channel->api_key,
            $audience->audience_ulid,
            $body,
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        $audience->last_contact_count = $result->contactCount;
        $audience->last_synced_at = now();
        $audience->save();

        return $audience->refresh();
    }
}
