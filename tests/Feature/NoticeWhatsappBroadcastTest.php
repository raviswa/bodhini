<?php

namespace Tests\Feature;

use App\Actions\Autom8\RecordGuardianMarketingConsent;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Notice\BroadcastNoticeToWhatsapp;
use App\Enums\AuditAction;
use App\Enums\NoticeStatus;
use App\Exceptions\InvalidValueException;
use App\Livewire\ShowNotice;
use App\Models\AuditEvent;
use App\Models\Notice;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NoticeWhatsappBroadcastTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: School, 1: Organization, 2: TenantWhatsappChannel}
     */
    private function campusWithChannel(): array
    {
        $school = $this->workingSchool();

        if ($school->organization_id === null) {
            $school->update(['organization_id' => Organization::factory()->create()->id]);
            $school->refresh();
        }

        $organization = $school->organization;
        $channel = TenantWhatsappChannel::factory()
            ->forOrganization($organization)
            ->connected()
            ->create(['school_id' => $school->id, 'campus_key' => $school->public_id]);

        school_context()->set($school, remember: false);

        return [$school, $organization, $channel];
    }

    private function guardianOfNewLearner(School $school, string $phone, string $name): User
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => $phone, 'name' => $name]);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        return $guardian;
    }

    private function publishedNotice(School $school): Notice
    {
        return Notice::factory()->create([
            'school_id' => $school->id,
            'status' => NoticeStatus::Published,
            'title' => 'Sports day',
            'content' => '<p>Bring <strong>water</strong> &amp; a hat.</p><p>Gates open at 8.</p>',
        ]);
    }

    public function test_an_opted_in_guardian_gets_the_notice_and_an_opted_out_guardian_does_not(): void
    {
        [$school, $organization, $channel] = $this->campusWithChannel();
        $optedIn = $this->guardianOfNewLearner($school, '+919911199988', 'Asha Rao');
        $optedOut = $this->guardianOfNewLearner($school, '+919911199977', 'Ravi Iyer');
        $this->guardianOfNewLearner($school, '+919911199966', 'Kiran Das');
        $consent = app(RecordGuardianMarketingConsent::class);
        $consent->recordOptIn($organization, $optedIn->phone, 'portal');
        $consent->recordOptIn($organization, $optedOut->phone, 'portal');
        $consent->recordOptOut($organization, $optedOut->phone, 'all');

        $notice = $this->publishedNotice($school);

        $result = app(BroadcastNoticeToWhatsapp::class)->broadcast($notice);

        $this->assertSame(['queued' => 2, 'skipped' => 1], $result);
        $recipients = $channel->outboxEvents()->where('event_type', 'announcement_broadcast')->get()->pluck('payload.recipient')->all();
        $this->assertEqualsCanonicalizing(['+919911199988', '+919911199966'], $recipients);
        $this->assertNotContains('+919911199977', $recipients);

        $sent = $channel->outboxEvents()->get()->first(fn ($event): bool => $event->payload['recipient'] === '+919911199988');
        $this->assertSame('Asha Rao', $sent->payload['variables']['guardian_name']);
        $this->assertSame('Sports day', $sent->payload['variables']['headline']);
        $this->assertSame('Bring water & a hat. Gates open at 8.', $sent->payload['variables']['body']);

        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::NoticeBroadcastToWhatsapp->value,
            'subject_id' => $notice->id,
        ]);
        $this->assertSame(2, AuditEvent::query()->where('action', AuditAction::NoticeBroadcastToWhatsapp)->first()->context['queued']);
    }

    public function test_a_guardian_with_two_learners_gets_one_message_and_a_rerun_adds_none(): void
    {
        [$school, , $channel] = $this->campusWithChannel();
        $guardian = $this->guardianOfNewLearner($school, '+919911199988', 'Asha Rao');
        $second = StudentRecord::factory()->create(['school_id' => $school->id]);
        app(ChangeGuardianLink::class)->link($guardian, $second->user, $this->memberOf($school));
        $notice = $this->publishedNotice($school);

        app(BroadcastNoticeToWhatsapp::class)->broadcast($notice);
        app(BroadcastNoticeToWhatsapp::class)->broadcast($notice);

        $this->assertSame(1, $channel->outboxEvents()->count());
    }

    public function test_a_draft_notice_cannot_be_broadcast(): void
    {
        [$school] = $this->campusWithChannel();
        $notice = Notice::factory()->create(['school_id' => $school->id, 'status' => NoticeStatus::Draft]);

        $this->expectException(InvalidValueException::class);

        app(BroadcastNoticeToWhatsapp::class)->broadcast($notice);
    }

    public function test_a_campus_without_a_channel_cannot_broadcast(): void
    {
        $school = School::factory()->create();
        $notice = $this->publishedNotice($school);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('no connected WhatsApp channel');

        app(BroadcastNoticeToWhatsapp::class)->broadcast($notice);
    }

    public function test_staff_with_the_broadcast_permission_can_send_a_published_notice_from_its_screen(): void
    {
        [$school, , $channel] = $this->campusWithChannel();
        $this->authorized_user(['read notice', 'update notice', 'send whatsapp broadcasts'], $school);
        $this->guardianOfNewLearner($school, '+919911199988', 'Asha Rao');
        $notice = $this->publishedNotice($school);

        Livewire::test(ShowNotice::class, ['notice' => $notice])
            ->assertSee('Send on WhatsApp')
            ->call('broadcastToWhatsapp')
            ->assertHasNoErrors();

        $this->assertSame(1, $channel->outboxEvents()->count());
    }

    public function test_the_button_is_hidden_and_the_call_refused_without_the_broadcast_permission(): void
    {
        [$school, , $channel] = $this->campusWithChannel();
        $this->authorized_user(['read notice', 'update notice'], $school);
        $this->guardianOfNewLearner($school, '+919911199988', 'Asha Rao');
        $notice = $this->publishedNotice($school);

        Livewire::test(ShowNotice::class, ['notice' => $notice])
            ->assertDontSee('Send on WhatsApp')
            ->call('broadcastToWhatsapp')
            ->assertForbidden();

        $this->assertSame(0, $channel->outboxEvents()->count());
    }

    public function test_the_button_is_hidden_for_an_unpublished_notice(): void
    {
        [$school] = $this->campusWithChannel();
        $this->authorized_user(['read notice', 'update notice', 'send whatsapp broadcasts'], $school);
        $notice = Notice::factory()->create(['school_id' => $school->id, 'status' => NoticeStatus::Draft]);

        Livewire::test(ShowNotice::class, ['notice' => $notice])
            ->assertDontSee('Send on WhatsApp')
            ->call('broadcastToWhatsapp')
            ->assertHasErrors('notice');
    }
}
