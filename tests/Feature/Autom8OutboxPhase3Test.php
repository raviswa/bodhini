<?php

namespace Tests\Feature;

use App\Actions\Autom8\EnqueueAutom8PartnerEvent;
use App\Contracts\Autom8\Autom8Client;
use App\Enums\Autom8OutboxStatus;
use App\Enums\WhatsappTemplateBindingStatus;
use App\Enums\WhatsappTemplateCategory;
use App\Exceptions\Autom8SendBlockedException;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappTemplateBinding;
use App\Services\Autom8\FakeAutom8Client;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Autom8OutboxPhase3Test extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_enqueue_delivers_partner_event_matching_contract_fixture(): void
    {
        $organization = Organization::factory()->create();
        $channel = TenantWhatsappChannel::factory()
            ->forOrganization($organization)
            ->connected()
            ->create();

        $fixturePath = base_path('docs/contracts/bodhini/v1/fixtures/event-fee-due-reminder.json');
        /** @var array{body: array<string, mixed>} $fixture */
        $fixture = json_decode((string) file_get_contents($fixturePath), true, flags: JSON_THROW_ON_ERROR);

        $body = $fixture['body'];
        $idempotencyKey = '01ARZ3NDEKTSV4RRFFQ69G5FB0';

        /** @var array<string, string> $variables */
        $variables = $body['variables'];

        $outbox = app(EnqueueAutom8PartnerEvent::class)->enqueue(
            $channel,
            (string) $body['type'],
            (string) $body['language'],
            (string) $body['recipient'],
            (string) $body['campus_key'],
            $variables,
            $idempotencyKey,
            consentRef: (string) $body['consent_ref'],
        );

        $outbox->refresh();

        $this->assertSame(Autom8OutboxStatus::Delivered, $outbox->status);
        $this->assertNotNull($outbox->autom8_message_id);

        $this->assertSame((string) $body['type'], $outbox->payload['type']);
        $this->assertSame((string) $body['template_slug'], $outbox->payload['template_slug']);
        $this->assertSame((string) $body['language'], $outbox->payload['language']);
        $this->assertSame('utility', $outbox->payload['category_intent']);
        $this->assertEqualsCanonicalizing($variables, $outbox->payload['variables']);
        $this->assertSame((string) $body['recipient'], $outbox->payload['recipient']);
        $this->assertSame((string) $body['campus_key'], $outbox->payload['campus_key']);
        $this->assertSame((string) $body['consent_ref'], $outbox->payload['consent_ref']);

        $fake = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $fake);
        $this->assertArrayHasKey($idempotencyKey, $fake->eventsByIdempotencyKey);
    }

    public function test_enqueue_is_idempotent_per_channel(): void
    {
        $channel = TenantWhatsappChannel::factory()->connected()->create();
        $key = (string) Str::ulid();
        $variables = [
            'guardian_name' => 'Asha',
            'child_first_name' => 'Ira',
            'campus_name' => 'Adyar',
            'amount' => '2500',
            'due_date' => '30 Dec 2026',
        ];

        $first = app(EnqueueAutom8PartnerEvent::class)->enqueue(
            $channel,
            'fee_due_reminder',
            'en',
            '+919876543210',
            TenantWhatsappChannel::ORG_CAMPUS_KEY,
            $variables,
            $key,
        );

        $second = app(EnqueueAutom8PartnerEvent::class)->enqueue(
            $channel,
            'fee_due_reminder',
            'en',
            '+919876543210',
            TenantWhatsappChannel::ORG_CAMPUS_KEY,
            $variables,
            $key,
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $channel->outboxEvents()->count());
    }

    public function test_recategorized_binding_falls_back_to_default_utility_slug(): void
    {
        $channel = TenantWhatsappChannel::factory()->connected()->create();

        WhatsappTemplateBinding::factory()->create([
            'tenant_whatsapp_channel_id' => $channel->id,
            'system_slug' => 'fee_due_reminder',
            'language' => 'ta',
            'status' => WhatsappTemplateBindingStatus::Approved,
            'category' => WhatsappTemplateCategory::Marketing,
        ]);

        $outbox = app(EnqueueAutom8PartnerEvent::class)->enqueue(
            $channel,
            'fee_due_reminder',
            'ta',
            '+919876543210',
            $channel->campus_key,
            [
                'guardian_name' => 'Asha',
                'child_first_name' => 'Ira',
                'campus_name' => 'Adyar',
                'amount' => '2500',
                'due_date' => '30 Dec 2026',
            ],
        );

        $this->assertSame('test_message', $outbox->payload['template_slug']);
        $this->assertSame(['template_recategorized_to_marketing'], $outbox->resolution_warnings);
    }

    public function test_marketing_intent_blocked_without_consent(): void
    {
        $organization = Organization::factory()->create();
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create();

        $this->expectException(Autom8SendBlockedException::class);

        app(EnqueueAutom8PartnerEvent::class)->enqueue(
            $channel,
            'announcement_broadcast',
            'en',
            '+919876543210',
            $channel->campus_key,
            [
                'guardian_name' => 'Asha',
                'headline' => 'Hello',
                'body' => 'World',
            ],
            categoryIntent: 'marketing',
        );
    }

    public function test_outbox_uses_own_channel_api_key_not_another_channel(): void
    {
        $channelA = TenantWhatsappChannel::factory()->connected()->create([
            'api_key' => 'a8k_channel_a_secret',
        ]);
        $channelB = TenantWhatsappChannel::factory()->connected()->create([
            'api_key' => 'a8k_channel_b_secret',
        ]);

        app(EnqueueAutom8PartnerEvent::class)->enqueue(
            $channelA,
            'test_message',
            'en',
            '+919800000001',
            $channelA->campus_key,
            ['guardian_name' => 'A'],
        );

        $delivered = $channelA->outboxEvents()->first();
        $this->assertNotNull($delivered);
        $this->assertSame(Autom8OutboxStatus::Delivered, $delivered->status);

        $this->assertSame(0, $channelB->outboxEvents()->count());
    }
}
