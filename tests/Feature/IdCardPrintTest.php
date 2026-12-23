<?php

namespace Tests\Feature;

use App\Actions\IdCard\IssueIdCredential;
use App\Actions\IdCard\SaveIdCardTemplate;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Identity\UpdateGuardianLink;
use App\Enums\AuditAction;
use App\Enums\GuardianConsentKind;
use App\Enums\IdCardOrientation;
use App\Enums\IdCardPattern;
use App\Enums\IdCredentialSubjectType;
use App\Livewire\IdCardTemplateForm;
use App\Models\IdCardTemplate;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\IdCard\IdCardDesignCatalog;
use App\Services\IdCard\IdCardFaceBuilder;
use App\Services\IdCard\IdCardPdfPrinter;
use App\Services\IdCard\IdCardPreviewFace;
use App\Services\IdCard\MissingIdCardPhotoFinder;
use App\Services\Print\PrintService;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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
        $this->assertSame(IdCardPattern::Corners, $template->pattern);
        $this->assertTrue($template->show_logo);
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
        $this->assertSame(2, $this->pdfPageCount($response->getContent()));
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
            ->assertSee('Card preview')
            ->assertSee('Sample child')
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
        $this->assertStringStartsWith('data:image/png;base64,', $face['qr_data_uri']);
        $this->assertSame($student->user->name, $face['person_name']);
    }

    public function test_face_builder_includes_parent_health_and_campus_details(): void
    {
        $school = $this->workingSchool();
        $school->forceFill([
            'address' => '7 Venkateswara Nagar Main Rd',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'postal_code' => '600087',
            'phone' => '9884341413',
        ])->save();

        $office = $this->authorized_user(['issue id cards', 'print id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $mother = User::factory()->create(['name' => 'Latha Rameshkumar', 'phone' => '9940700692']);
        $father = User::factory()->create(['name' => 'Rameshkumar Kandasamy', 'phone' => '9940700693']);
        foreach ([$mother, $father] as $guardian) {
            $guardian->assignRole('parent');
            $guardian->parentRecord()->create(['user_id' => $guardian->id]);
            app(ChangeGuardianLink::class)->link($guardian, $student->user, auth()->user());
        }
        app(UpdateGuardianLink::class)->update($mother, $student->user, ['relationship' => 'Mother', 'is_fee_payer' => true], auth()->user());
        app(UpdateGuardianLink::class)->update($father, $student->user, ['relationship' => 'Father'], auth()->user());

        StudentHealthRecord::query()->create([
            'school_id' => $school->id,
            'student_record_id' => $student->id,
            'blood_group' => 'O Positive',
            'emergency_contact_name' => 'Latha Rameshkumar',
            'emergency_contact_phone' => '9940700692',
        ]);

        $template = app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'portrait-campus',
            'orientation' => 'portrait',
            'pattern' => 'corners',
            'show_blood_group' => true,
            'show_guardian_details' => true,
            'show_academic_year' => true,
            'show_logo' => true,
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

        $this->assertSame('Latha Rameshkumar', $face['mother_name']);
        $this->assertSame('Rameshkumar Kandasamy', $face['father_name']);
        $this->assertSame('9940700692', $face['guardian_phone']);
        $this->assertSame('O Positive', $face['blood_group']);
        $this->assertSame('9940700692', $face['emergency_contact']);
        $this->assertSame('corners', $face['pattern']);
        $this->assertSame('portrait', $face['orientation']);
        $this->assertStringContainsString('Chennai', (string) $face['school_address']);
        $this->assertNotNull($face['academic_year']);

        $html = view('prints.id-cards.sheet', [
            'faces' => [$face],
            'orientation' => 'portrait',
        ])->render();

        $this->assertStringContainsString('M. Name', $html);
        $this->assertStringContainsString('Latha Rameshkumar', $html);
        $this->assertStringContainsString('Emergency contact', $html);
        $this->assertStringContainsString('9940700692', $html);
        $this->assertStringContainsString('If found, please return to the school office.', $html);
        $this->assertStringContainsString('Authorised signatory', $html);
        $this->assertStringContainsString('Scan to verify', $html);
        $this->assertStringContainsString('Noto Sans', $html);
        $this->assertStringNotContainsString('QR at issue', $html);
    }

    public function test_template_form_offers_orientation_pattern_and_logo(): void
    {
        $this->workingSchool();
        $this->authorized_user(['print id cards']);

        Livewire::test(IdCardTemplateForm::class)
            ->assertSee('Orientation')
            ->assertSee('Portrait')
            ->assertSee('Landscape')
            ->assertSee('Layout')
            ->assertSee('Campus')
            ->assertSee('Ribbon')
            ->assertSee('A shape')
            ->assertSee('V shape')
            ->assertSee('Card preview')
            ->assertSee('Sample child')
            ->assertSee('No photo')
            ->assertSee('Pattern')
            ->assertSee('Corner triangles')
            ->assertSee('Bottom stripe')
            ->assertSee('No pattern')
            ->assertSee('Show school logo')
            ->assertSee('Remove logo background')
            ->assertSee('Primary')
            ->assertSee('Secondary')
            ->assertSee('Accent')
            ->assertSee('Preschool bands')
            ->assertSee('Corner shapes')
            ->assertSee('Wave bands')
            ->assertSee('Crest header')
            ->set('orientation', 'landscape')
            ->assertSet('designKey', 'landscape-campus')
            ->call('selectPattern', 'stripe')
            ->assertSet('pattern', 'stripe')
            ->call('selectDesign', 'landscape-coral')
            ->assertDontSee('Corner triangles')
            ->assertSee('Ribbon')
            ->call('selectDesign', 'landscape-band')
            ->assertDontSee('Corner triangles')
            ->set('primary', '#7C2D12')
            ->set('secondary', '#FDE68A')
            ->set('accent', '#0F766E')
            ->set('removeLogoBackground', 'yes')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('id_card_templates', [
            'school_id' => $this->workingSchool()->id,
            'orientation' => 'landscape',
            'pattern' => 'stripe',
            'design_key' => 'landscape-band',
            'remove_logo_background' => true,
        ]);

        $saved = IdCardTemplate::query()
            ->where('school_id', $this->workingSchool()->id)
            ->where('is_default', true)
            ->first();

        $this->assertSame('#7C2D12', $saved?->colours['primary'] ?? null);
        $this->assertSame('#FDE68A', $saved?->colours['secondary'] ?? null);
        $this->assertSame('#0F766E', $saved?->colours['accent'] ?? null);
    }

    public function test_template_form_previews_the_chosen_layout_colours_and_pattern(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['print id cards']);

        $preview = app(IdCardPreviewFace::class)->build($school, [
            'design_key' => 'portrait-wave',
            'orientation' => 'portrait',
            'pattern' => 'stripe',
            'colours' => ['primary' => '#7C2D12'],
        ]);

        $this->assertSame('wave', $preview['layout']);
        $this->assertSame('#7C2D12', $preview['colours']['primary']);
        $this->assertSame('Sample child', $preview['person_name']);
        $this->assertNull($preview['photo_data_uri']);

        $html = view('prints.id-cards.face', ['face' => $preview])->render();
        $this->assertStringContainsString('Sample child', $html);
        $this->assertStringContainsString('#7C2D12', $html);

        Livewire::test(IdCardTemplateForm::class)
            ->assertSee('Card preview')
            ->assertSee('Sample child')
            ->assertSeeHtml('id-card')
            ->set('primary', '#7C2D12')
            ->assertSeeHtml('#7C2D12')
            ->call('selectPattern', 'none')
            ->assertSet('pattern', 'none')
            ->assertSee('No pattern')
            ->call('selectDesign', 'portrait-blobs')
            ->assertDontSee('Corner triangles')
            ->assertSee('Sample child')
            ->assertSeeHtml('#0F4C5C');
    }

    public function test_saved_orientation_overrides_the_packed_design(): void
    {
        $school = $this->workingSchool();
        $office = $this->authorized_user(['print id cards', 'issue id cards']);

        $template = app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'landscape-coral',
            'orientation' => 'portrait',
            'pattern' => 'none',
        ], auth()->user());

        $this->assertSame(IdCardOrientation::Portrait, $template->orientation);
        $this->assertSame(IdCardPattern::None, $template->pattern);

        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $pdf = app(IdCardPdfPrinter::class)->download(
            $template,
            [['credential' => $issued['credential'], 'token' => $issued['token']]],
        )->getContent();

        $this->assertSame(2, $this->pdfPageCount((string) $pdf));
    }

    public function test_reprint_without_a_passed_token_still_prints_a_verification_qr(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards', 'print id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $template = app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'portrait-campus',
            'orientation' => 'portrait',
        ], auth()->user());

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $this->assertSame($issued['token'], $issued['credential']->fresh()->printableToken());

        $face = app(IdCardFaceBuilder::class)->build(
            $issued['credential']->fresh(),
            $template,
            ['token' => $issued['credential']->fresh()->printableToken()],
        );

        $this->assertNotNull($face['qr_data_uri']);
        $this->assertStringContainsString('/c/'.$issued['token'], (string) $face['public_url']);

        $pdf = app(IdCardPdfPrinter::class)->download(
            $template,
            [['credential' => $issued['credential']->fresh()]],
        )->getContent();

        $this->assertSame(2, $this->pdfPageCount((string) $pdf));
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
        $this->assertSame(2, $this->pdfPageCount($pdf));
        $this->assertTrue(
            str_contains($pdf, 'NotoSansTamil') || str_contains($pdf, 'Noto Sans Tamil'),
            'Tamil ID card text should embed Noto Sans Tamil.',
        );
    }

    public function test_design_catalog_keys_are_unique(): void
    {
        $keys = app(IdCardDesignCatalog::class)->keys();

        $this->assertCount(34, $keys);
        $this->assertCount(34, array_unique($keys));
        $this->assertContains('portrait-campus', $keys);
        $this->assertContains('landscape-campus', $keys);
        $this->assertContains('portrait-band', $keys);
        $this->assertContains('landscape-ledger', $keys);

        $designs = app(IdCardDesignCatalog::class);
        $this->assertSame('ribbon', $designs->get('portrait-coral')['motif']);
        $this->assertSame('a-frame', $designs->get('portrait-teal')['motif']);
        $this->assertSame('vee', $designs->get('portrait-indigo')['motif']);
        $this->assertSame('twin-ribbon', $designs->get('portrait-forest')['motif']);
        $this->assertSame('diamond', $designs->get('portrait-slate')['motif']);
        $this->assertSame('sunburst', $designs->get('portrait-sun')['motif']);
    }

    public function test_colour_families_print_distinct_motifs(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['print id cards']);

        foreach ([
            'portrait-campus' => 'id-card-motif-campus',
            'portrait-coral' => 'id-card-motif-ribbon',
            'portrait-teal' => 'id-card-motif-a-frame',
            'portrait-indigo' => 'id-card-motif-vee',
            'portrait-forest' => 'id-card-motif-twin-ribbon',
            'portrait-slate' => 'id-card-motif-diamond',
            'portrait-sun' => 'id-card-motif-sunburst',
        ] as $designKey => $marker) {
            $face = app(IdCardPreviewFace::class)->build($school, [
                'design_key' => $designKey,
                'orientation' => 'portrait',
                'pattern' => 'corners',
            ]);

            $html = view('prints.id-cards.face', ['face' => $face])->render();
            $this->assertStringContainsString($marker, $html);
            $this->assertSame('classic', $face['layout']);

            if (in_array($designKey, ['portrait-coral', 'portrait-forest'], true)) {
                $this->assertStringContainsString('id-card-name-ribbon', $html);
            }

            if ($designKey === 'portrait-teal') {
                $this->assertStringContainsString('border-bottom:', $html);
            }

            if ($designKey === 'portrait-indigo') {
                $this->assertStringContainsString('border-top:', $html);
            }
        }
    }

    public function test_reprint_forms_are_marked_as_downloads(): void
    {
        Storage::fake('public');
        config(['jetstream.profile_photo_disk' => 'public']);

        $school = $this->workingSchool();
        $office = $this->authorized_user(['print id cards', 'issue id cards']);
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

        app(SaveIdCardTemplate::class)->save($school, [
            'design_key' => 'portrait-panel',
        ], auth()->user());
        app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $office->get(route('id-cards.index', ['photos' => 'all']))
            ->assertOk()
            ->assertSee('data-download="true"', false)
            ->assertSee('Reprint');
    }

    public function test_every_design_prints_two_pages_with_campus_details_and_a_png_qr(): void
    {
        Storage::fake('public');
        config(['jetstream.profile_photo_disk' => 'public']);

        $school = $this->workingSchool();
        $school->forceFill([
            'name' => 'Vidhya Sadhan, Valasaravakkam',
            'address' => '7, Venkateshwara Nagar Main Road',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'postal_code' => '600087',
            'phone' => '9884015001',
        ])->save();

        $this->authorized_user(['issue id cards', 'print id cards']);
        $photoPath = 'profile-photos/print-child.jpg';
        Storage::disk('public')->put($photoPath, $this->jpegBytes());
        $photoHash = hash('sha256', (string) Storage::disk('public')->get($photoPath));

        $user = User::factory()->create([
            'name' => 'A. Ajith Kumar',
            'email' => 'verylong.student.email.address@example-school.test',
            'address' => '12, Second Cross Street, Venkateshwara Nagar',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'profile_photo_path' => $photoPath,
        ]);
        $student = StudentRecord::factory()->create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'admission_number' => '26/853111',
        ]);

        $mother = User::factory()->create(['name' => 'Priyadarshini M.G.S', 'phone' => '9884015001']);
        $father = User::factory()->create(['name' => 'Arun M', 'phone' => '9884015002']);
        foreach ([$mother, $father] as $guardian) {
            $guardian->assignRole('parent');
            $guardian->parentRecord()->create(['user_id' => $guardian->id]);
            app(ChangeGuardianLink::class)->link($guardian, $student->user, auth()->user());
        }
        app(UpdateGuardianLink::class)->update($mother, $student->user, ['relationship' => 'Mother', 'is_fee_payer' => true], auth()->user());
        app(UpdateGuardianLink::class)->update($father, $student->user, ['relationship' => 'Father'], auth()->user());
        app(UpdateGuardianLink::class)->recordConsent($mother, $student->user, GuardianConsentKind::PhotoOnId, auth()->user(), true);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        foreach (app(IdCardDesignCatalog::class)->all() as $design) {
            $template = app(SaveIdCardTemplate::class)->save($school, [
                'design_key' => $design['key'],
            ], auth()->user());

            $face = app(IdCardFaceBuilder::class)->build(
                $issued['credential'],
                $template,
                ['token' => $issued['token']],
            );

            $this->assertStringStartsWith('data:image/png;base64,', (string) $face['qr_data_uri'], $design['key']);
            $this->assertNotNull($face['photo_data_uri'], $design['key']);
            $this->assertSame('A. Ajith Kumar', $face['person_name'], $design['key']);
            $this->assertSame('Priyadarshini M.G.S', $face['mother_name'], $design['key']);
            $this->assertSame('Arun M', $face['father_name'], $design['key']);
            $this->assertSame('26/853111', $face['admission_or_staff_number'], $design['key']);

            $html = view('prints.id-cards.sheet', [
                'faces' => [$face],
                'orientation' => $face['orientation'],
            ])->render();

            $this->assertStringContainsString('data:image/png;base64,', $html, $design['key']);
            $this->assertStringContainsString((string) $face['photo_data_uri'], $html, $design['key']);
            $this->assertStringContainsString('A. Ajith Kumar', $html, $design['key']);
            $this->assertStringContainsString('Priyadarshini M.G.S', $html, $design['key']);
            $this->assertStringContainsString('Scan to verify', $html, $design['key']);
            $this->assertStringNotContainsString('data:image/svg+xml', $html, $design['key']);

            $pdf = app(IdCardPdfPrinter::class)->download(
                $template,
                [['credential' => $issued['credential'], 'token' => $issued['token']]],
            )->getContent();

            $this->assertSame(2, $this->pdfPageCount((string) $pdf), $design['key']);
        }

        $user->refresh();
        $this->assertSame($photoPath, $user->profile_photo_path);
        $this->assertTrue(Storage::disk('public')->exists($photoPath));
        $this->assertSame($photoHash, hash('sha256', (string) Storage::disk('public')->get($photoPath)));
    }

    public function test_split_backs_print_the_school_name_in_a_contrasting_colour(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['print id cards']);

        foreach (['portrait-split', 'landscape-split'] as $designKey) {
            $face = app(IdCardPreviewFace::class)->build($school, [
                'design_key' => $designKey,
            ]);
            $html = view('prints.id-cards.back', ['face' => $face])->render();

            $this->assertStringContainsString($face['school_name'], $html, $designKey);
            $this->assertStringContainsString('color: #14B8A6', $html, $designKey);
            $this->assertDoesNotMatchRegularExpression('/color:\s*#0F3D4C[^>]*>'.preg_quote($face['school_name'], '/').'/', $html, $designKey);
        }
    }

    public function test_slate_and_sun_backs_keep_header_bars_off_the_qr(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['print id cards']);

        foreach (['landscape-slate', 'portrait-slate', 'landscape-sun', 'portrait-sun'] as $designKey) {
            $face = app(IdCardPreviewFace::class)->build($school, [
                'design_key' => $designKey,
            ]);
            $back = view('prints.id-cards.back', ['face' => $face])->render();
            $front = view('prints.id-cards.face', ['face' => $face])->render();
            $headerBar = str_starts_with($designKey, 'landscape') ? 'top: 11mm' : 'top: 12.5mm';

            $this->assertStringContainsString($headerBar, $front, $designKey);
            $this->assertStringNotContainsString($headerBar, $back, $designKey);
        }
    }

    public function test_ribbon_and_chevron_cards_print_on_one_page_each_side(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards', 'print id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        foreach (['portrait-coral', 'landscape-coral', 'portrait-teal', 'portrait-indigo', 'portrait-forest'] as $designKey) {
            $template = app(SaveIdCardTemplate::class)->save($school, [
                'design_key' => $designKey,
            ], auth()->user());

            $pdf = app(IdCardPdfPrinter::class)->download(
                $template,
                [['credential' => $issued['credential'], 'token' => $issued['token']]],
            )->getContent();

            $this->assertSame(2, $this->pdfPageCount((string) $pdf), $designKey);
        }
    }

    public function test_new_layouts_print_campus_details_and_keep_colour_overrides(): void
    {
        $school = $this->workingSchool();
        $school->forceFill(['name' => 'Bodhini Campus'])->save();
        $this->authorized_user(['issue id cards', 'print id cards']);

        $user = User::factory()->create(['name' => 'Asha Raman']);
        $student = StudentRecord::factory()->create([
            'school_id' => $school->id,
            'user_id' => $user->id,
        ]);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        foreach (['portrait-band', 'portrait-blobs', 'landscape-ledger', 'portrait-panel', 'landscape-wave', 'landscape-slash', 'portrait-crest'] as $designKey) {
            $template = app(SaveIdCardTemplate::class)->save($school, [
                'design_key' => $designKey,
                'colours' => [
                    'primary' => '#7C2D12',
                    'secondary' => '#FDE68A',
                    'accent' => '#0F766E',
                ],
            ], auth()->user());

            $face = app(IdCardFaceBuilder::class)->build(
                $issued['credential'],
                $template,
                ['token' => $issued['token']],
            );

            $this->assertSame('#7C2D12', $face['colours']['primary']);
            $this->assertSame('#FDE68A', $face['colours']['secondary']);
            $this->assertSame('#0F766E', $face['colours']['accent']);
            $this->assertNotSame('classic', $face['layout']);

            $html = view('prints.id-cards.sheet', [
                'faces' => [$face],
                'orientation' => $face['orientation'],
            ])->render();

            $this->assertStringContainsString('Bodhini Campus', $html);
            $this->assertStringContainsString('Asha Raman', $html);
            $this->assertStringContainsString('#7C2D12', $html);
            $this->assertStringNotContainsString('LOREM IPSUM', $html);
            $this->assertStringNotContainsString('NAME SURNAME', $html);
            $this->assertStringNotContainsString('FREE HINDI DESIGN', $html);
            $this->assertStringNotContainsString('SCHOOL NAME', $html);
            $this->assertStringContainsString('Scan to verify', $html);
            $this->assertStringContainsString('Noto Sans', $html);

            $pdf = app(IdCardPdfPrinter::class)->download(
                $template,
                [['credential' => $issued['credential'], 'token' => $issued['token']]],
            )->getContent();

            $this->assertSame(2, $this->pdfPageCount((string) $pdf), $designKey);
        }
    }

    private function pdfPageCount(string $pdf): int
    {
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdf, $matches);

        return count($matches[0]);
    }

    private function jpegBytes(): string
    {
        $image = imagecreatetruecolor(180, 220);
        $fill = imagecolorallocate($image, 196, 92, 38);
        imagefilledrectangle($image, 0, 0, 179, 219, $fill);
        ob_start();
        imagejpeg($image, null, 85);

        return (string) ob_get_clean();
    }
}
