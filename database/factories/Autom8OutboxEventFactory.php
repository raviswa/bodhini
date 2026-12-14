<?php

namespace Database\Factories;

use App\Enums\Autom8OutboxStatus;
use App\Models\Autom8OutboxEvent;
use App\Models\TenantWhatsappChannel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Autom8OutboxEvent>
 */
class Autom8OutboxEventFactory extends Factory
{
    protected $model = Autom8OutboxEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_whatsapp_channel_id' => TenantWhatsappChannel::factory()->connected(),
            'idempotency_key' => (string) Str::ulid(),
            'correlation_id' => (string) Str::ulid(),
            'event_type' => 'test_message',
            'payload' => [
                'type' => 'test_message',
                'template_slug' => 'test_message',
                'language' => 'en',
                'category_intent' => 'utility',
                'variables' => ['guardian_name' => 'Test'],
                'recipient' => '+919876543210',
                'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
                'consent_ref' => (string) Str::ulid(),
            ],
            'resolution_warnings' => [],
            'status' => Autom8OutboxStatus::Pending,
            'attempts' => 0,
        ];
    }
}
