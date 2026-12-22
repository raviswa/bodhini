<?php

namespace Tests\Feature;

use App\Actions\IdCard\IssueIdCredential;
use App\Actions\IdCard\SaveIdCardTemplate;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Identity\UpdateGuardianLink;
use App\Enums\AuditAction;
use App\Enums\GuardianConsentKind;
use App\Enums\IdCardOrientation;
use App\Enums\IdCredentialSubjectType;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\IdCard\IdCardDesignCatalog;
use App\Services\IdCard\IdCardFaceBuilder;
use App\Services\IdCard\IdCardPdfPrinter;
use App\Services\IdCard\MissingIdCardPhotoFinder;
use App\Services\Print\PrintService;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdCardPrintTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_campus_can_save_a_default_template_with_colour_overrides(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['print id cards']);

        $template = app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'portrait-teal',
            'name' => 'Vidhya cards',
            'colours' => [
                'primary' => '#0D9488',
            ],
            'show_blood_group' => true,
            'back_phone' => '9876543210',
            'back_text' => 'Return to office',
        ], auth()->user());

        $this->assertSame('portrait-teal', $template->design_key);
        $this->assertSame(IdCardOrientation::Portrait, $template->orientation);
        $this->assertSame('#0D9488', $template->colours['primary']);
        $this->assertTrue($template->is_default);
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::IdCardTemplateSaved->value,
        ]);
    }

    public function test_issue_and_print_returns_a_pdf_with_the_qr_payload(): void
    {
        $school = $this->workingSchool();
        $office = $this->authorized_user(['issue id cards', 'print id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'landscape-coral',
            'name' => 'Default',
        ], auth()->user());

        $response = $office->post(route('id-cards.issue-and-print'), [
            'subject_type' => IdCredentialSubjectType::StudentRecord->value,
            'subject_id' => $student->id,
        ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('id_credentials', [
            'subject_id' => $student->id,
            'school_id' => $school->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::IdCardsPrinted->value,
        ]);
    }

    public function test_missing_photo_list_includes_active_cards_without_photos(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards', 'print id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $missing = app(MissingIdCardPhotoFinder::class)->forSchool($school->id);

        $this->assertCount(1, $missing);
        $this->assertSame($student->user->name, $missing[0]['name']);
    }

    public function test_missing_photo_list_skips_people_with_photos(): void
    {
        Storage::fake('public');
        config(['jetstream.profile_photo_disk' => 'public']);

        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards', 'print id cards']);

        $user = User::factory()->create([
            'profile_photo_path' => 'profile-photos/child.jpg',
        ]);
        Storage::disk('public')->put('profile-photos/child.jpg', 'fake-jpeg-bytes');

        $student = StudentRecord::factory()->create([
            'school_id' => $school->id,
            'user_id' => $user->id,
        ]);

        $parent = User::factory()->create();
        $parent->assignRole('parent');
        $parent->parentRecord()->create(['user_id' => $parent->id]);
        app(ChangeGuardianLink::class)->link($parent, $user, auth()->user());
        app(UpdateGuardianLink::class)->recordConsent($parent, $user, GuardianConsentKind::PhotoOnId, auth()->user(), true);

        app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $missing = app(MissingIdCardPhotoFinder::class)->forSchool($school->id);

        $this->assertCount(0, $missing);
    }

    public function test_public_landing_shows_a_valid_card(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $this->get(route('credentials.landing', ['token' => $issued['token']]))
            ->assertOk()
            ->assertSee($student->user->name)
            ->assertSee($issued['credential']->card_number);
    }

    public function test_public_landing_rejects_an_unknown_token(): void
    {
        $this->get(route('credentials.landing', ['token' => 'not-a-real-token']))
            ->assertNotFound()
            ->assertSee('not valid');
    }

    public function test_id_cards_index_requires_print_or_issue_permission(): void
    {
        $this->authorized_user([]);

        $this->get(route('id-cards.index'))->assertForbidden();
    }

    public function test_id_cards_index_lists_missing_photos_and_template_form(): void
    {
        $school = $this->workingSchool();
        $office = $this->authorized_user(['print id cards', 'issue id cards']);

        $office->get(route('id-cards.index'))
            ->assertOk()
            ->assertSee('Card template')
            ->assertSee('Children')
            ->assertSee('Missing photos');
    }

    public function test_id_cards_index_lists_children_who_have_photos(): void
    {
        Storage::fake('public');
        config(['jetstream.profile_photo_disk' => 'public']);

        $school = $this->workingSchool();
        $office = $this->authorized_user(['print id cards', 'issue id cards']);

        $withPhoto = User::factory()->create([
            'profile_photo_path' => 'profile-photos/child.jpg',
        ]);
        Storage::disk('public')->put('profile-photos/child.jpg', 'fake-jpeg-bytes');
        $photographed = StudentRecord::factory()->create([
            'school_id' => $school->id,
            'user_id' => $withPhoto->id,
            'admission_number' => 'VS-PHOTO',
        ]);

        $withoutPhoto = StudentRecord::factory()->create([
            'school_id' => $school->id,
            'admission_number' => 'VS-NONE',
        ]);

        $office->get(route('id-cards.index'))
            ->assertOk()
            ->assertSee(route('students.show', $photographed->user), false)
            ->assertDontSee(route('students.show', $withoutPhoto->user), false)
            ->assertSee('Photo on ID consent needed');

        $office->get(route('id-cards.index', ['q' => 'VS-NONE', 'photos' => 'all']))
            ->assertOk()
            ->assertSee(route('students.show', $withoutPhoto->user), false)
            ->assertDontSee(route('students.show', $photographed->user), false);
    }

    public function test_face_builder_merges_colour_overrides(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards', 'print id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $template = app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'landscape-indigo',
            'colours' => ['primary' => '#111111'],
        ], auth()->user());

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $face = app(IdCardFaceBuilder::class)->build(
            $issued['credential'],
            $template,
            ['token' => $issued['token']],
        );

        $this->assertSame('#111111', $face['colours']['primary']);
        $this->assertNotNull($face['qr_data_uri']);
        $this->assertSame($student->user->name, $face['person_name']);
    }

    public function test_dompdf_renders_an_indic_name_sample_without_error(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards', 'print id cards']);

        $user = User::factory()->create(['name' => 'அருண் குமார்']);
        $student = StudentRecord::factory()->create([
            'school_id' => $school->id,
            'user_id' => $user->id,
        ]);

        $template = app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'portrait-coral',
        ], auth()->user());

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $pdf = PrintService::render(
            'prints.id-cards.sheet',
            [
                'faces' => [
                    app(IdCardFaceBuilder::class)->build(
                        $issued['credential'],
                        $template,
                        ['token' => $issued['token']],
                    ),
                ],
                'orientation' => 'portrait',
            ],
            [
                'paper' => app(IdCardPdfPrinter::class)->cr80Paper(IdCardOrientation::Portrait),
            ],
        );

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(500, strlen($pdf));
    }

    public function test_design_catalog_keys_are_unique(): void
    {
        $keys = app(IdCardDesignCatalog::class)->keys();

        $this->assertCount(12, $keys);
        $this->assertCount(12, array_unique($keys));
    }
}
