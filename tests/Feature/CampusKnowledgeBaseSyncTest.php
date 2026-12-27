<?php

namespace Tests\Feature;

use App\Actions\Autom8\SyncCampusKnowledgeBaseToAutom8;
use App\Contracts\Autom8\Autom8Client;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Livewire\CampusKnowledgeBaseForm;
use App\Models\AuditEvent;
use App\Models\CampusKnowledgeBase;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\FakeAutom8Client;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CampusKnowledgeBaseSyncTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function connectedSchool(): School
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);
        TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
        ]);

        return $school;
    }

    public function test_sync_saves_the_faq_and_pushes_it_to_the_campus_key(): void
    {
        $school = $this->connectedSchool();
        $faq = [['question' => 'When do you open?', 'answer' => '8:30 am.']];

        $knowledgeBase = app(SyncCampusKnowledgeBaseToAutom8::class)->sync($school, $faq, 'Welcome');

        $fake = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $fake);
        $this->assertSame($school->public_id, $fake->lastKnowledgeBasePush['campus_key']);
        $this->assertSame('campus_faq', $fake->lastKnowledgeBasePush['body']['documents'][0]['slug']);
        $this->assertStringContainsString('When do you open?', $fake->lastKnowledgeBasePush['body']['documents'][0]['body']);
        $this->assertSame('brochure', $fake->lastKnowledgeBasePush['body']['documents'][1]['slug']);
        $this->assertSame('Welcome', $fake->lastKnowledgeBasePush['body']['documents'][1]['body']);
        $this->assertNotNull($knowledgeBase->last_synced_at);
        $this->assertEquals($faq, CampusKnowledgeBase::query()->where('school_id', $school->id)->firstOrFail()->faq_entries);
        $this->assertSame(1, AuditEvent::query()->where('action', AuditAction::KnowledgeBaseSynced)->count());
    }

    public function test_syncing_again_updates_the_same_row(): void
    {
        $school = $this->connectedSchool();
        $sync = app(SyncCampusKnowledgeBaseToAutom8::class);

        $sync->sync($school, [['question' => 'Q1', 'answer' => 'A1']]);
        $sync->sync($school, [['question' => 'Q2', 'answer' => 'A2']]);

        $this->assertSame(1, CampusKnowledgeBase::query()->where('school_id', $school->id)->count());
        $this->assertSame('Q2', CampusKnowledgeBase::query()->where('school_id', $school->id)->firstOrFail()->faq_entries[0]['question']);
    }

    public function test_sync_without_a_connected_channel_pushes_nothing(): void
    {
        $school = School::factory()->create();

        try {
            app(SyncCampusKnowledgeBaseToAutom8::class)->sync($school, [['question' => 'Q', 'answer' => 'A']]);
            $this->fail('A sync ran with no channel.');
        } catch (InvalidValueException) {
            $this->assertNull(app(Autom8Client::class)->lastKnowledgeBasePush);
            $this->assertSame(0, CampusKnowledgeBase::query()->count());
        }
    }

    public function test_faq_text_round_trips(): void
    {
        $entries = CampusKnowledgeBase::parseFaqText("Q: One?\nA: First.\n\nTwo?\nSecond\nline\n\n\nlonely question");

        $this->assertSame([
            ['question' => 'One?', 'answer' => 'First.'],
            ['question' => 'Two?', 'answer' => "Second\nline"],
        ], $entries);

        $this->assertSame("Q: One?\nA: First.", (new CampusKnowledgeBase(['faq_entries' => [$entries[0]]]))->faqText());
    }

    public function test_page_requires_the_permission(): void
    {
        $this->authorized_user([]);

        $this->get(route('whatsapp-knowledge-base.edit'))->assertForbidden();
    }

    public function test_staff_can_save_and_sync_from_the_form(): void
    {
        $school = $this->connectedSchool();
        $this->authorized_user(['manage whatsapp knowledge base'], $school);

        $this->get(route('whatsapp-knowledge-base.edit'))->assertOk();

        Livewire::test(CampusKnowledgeBaseForm::class)
            ->set('faqText', "Q: Fees?\nA: See the office.")
            ->call('sync')
            ->assertHasNoErrors();

        $this->assertStringContainsString('Fees?', app(Autom8Client::class)->lastKnowledgeBasePush['body']['documents'][0]['body']);
    }

    public function test_form_shows_an_error_when_autom8_sync_fails(): void
    {
        $school = $this->connectedSchool();
        $this->authorized_user(['manage whatsapp knowledge base'], $school);

        $fake = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $fake);
        $fake->knowledgeBaseFailure = new \RuntimeException('Autom8 knowledge base sync failed: 404');

        Livewire::test(CampusKnowledgeBaseForm::class)
            ->set('faqText', "Q: Fees?\nA: See the office.")
            ->call('sync')
            ->assertHasErrors(['sync'])
            ->assertSee('The FAQ was saved on this campus, but it could not be sent to the WhatsApp assistant. Try again.');

        $this->assertNull(CampusKnowledgeBase::query()->where('school_id', $school->id)->value('last_synced_at'));
        $this->assertSame('Fees?', CampusKnowledgeBase::query()->where('school_id', $school->id)->firstOrFail()->faq_entries[0]['question']);
    }

    public function test_form_refuses_text_with_no_complete_entry(): void
    {
        $school = $this->connectedSchool();
        $this->authorized_user(['manage whatsapp knowledge base'], $school);

        Livewire::test(CampusKnowledgeBaseForm::class)
            ->set('faqText', 'just a question')
            ->call('sync')
            ->assertHasErrors(['faqText']);

        $this->assertNull(app(Autom8Client::class)->lastKnowledgeBasePush);
    }
}
