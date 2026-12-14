<?php

namespace Database\Factories;

use App\Enums\WhatsappChannelStatus;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TenantWhatsappChannel>
 */
class TenantWhatsappChannelFactory extends Factory
{
    protected $model = TenantWhatsappChannel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $organization = Organization::factory()->create();

        return [
            'organization_id' => $organization->id,
            'school_id' => null,
            'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
            'status' => WhatsappChannelStatus::Disconnected,
        ];
    }

    public function connected(): static
    {
        return $this->state(fn (): array => [
            'status' => WhatsappChannelStatus::Connected,
            'autom8_workspace_id' => (string) Str::ulid(),
            'autom8_channel_id' => (string) Str::ulid(),
            'api_key' => 'a8k_test_'.Str::random(32),
            'api_key_prefix' => 'test',
            'webhook_secret_primary' => Str::random(40),
            'display_phone_number' => '+919876543210',
            'connected_at' => now(),
            'marketing_module_enabled' => true,
        ]);
    }

    public function forOrganization(Organization $organization): static
    {
        return $this->state(fn (): array => [
            'organization_id' => $organization->id,
        ]);
    }
}
