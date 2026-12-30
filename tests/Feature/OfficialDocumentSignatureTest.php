<?php

namespace Tests\Feature;

use App\Actions\Documents\ManageOfficialDocumentSignatures;
use App\Enums\AuditAction;
use App\Enums\EmploymentType;
use App\Enums\OfficialDocumentTemplate as Template;
use App\Exceptions\InvalidValueException;
use App\Livewire\ExperienceCertificateForm;
use App\Livewire\OfficialDocumentForm;
use App\Livewire\OfficialDocumentSignatureSettings;
use App\Models\AuditEvent;
use App\Models\OfficialDocumentSeal;
use App\Models\OfficialDocumentSignatory;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OfficialDocumentSignatureTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private const string PERMISSION = ManageOfficialDocumentSignatures::PERMISSION;

    private const string SIGNATURE = 'class="ec-signature"';

    private const string SEAL = 'class="ec-seal-image"';

    /** @var array<string, mixed> */
    private array $printed = [];

    public function test_only_administrators_hold_the_permission(): void
    {
        $this->assertTrue($this->role('admin')->hasPermissionTo(self::PERMISSION));
        $this->assertTrue($this->role('platform-admin')->hasPermissionTo(self::PERMISSION));
        $this->assertFalse($this->role('teacher')->hasPermissionTo(self::PERMISSION));
        $this->assertFalse($this->role('accountant')->hasPermissionTo(self::PERMISSION));

        Permission::query()->where('name', self::PERMISSION)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $migration = require database_path('migrations/2026_12_30_030100_backfill_document_signature_permission.php');
        $migration->up();
        $migration->up();

        $this->assertTrue($this->role('admin')->hasPermissionTo(self::PERMISSION));
        $this->assertTrue($this->role('platform-admin')->hasPermissionTo(self::PERMISSION));
        $this->assertFalse($this->role('teacher')->hasPermissionTo(self::PERMISSION));
    }

    public function test_the_setup_page_is_linked_for_administrators(): void
    {
        $admin = $this->authorized_user([self::PERMISSION, 'manage school settings', 'update student']);

        $admin->get(route('document-signatures.edit'))->assertOk()->assertSeeLivewire(OfficialDocumentSignatureSettings::class);
        $admin->get(route('schools.settings'))->assertOk()->assertSee(route('document-signatures.edit'));
        $admin->get(route('document-requests.index'))->assertOk()->assertSee(route('document-signatures.edit'));
    }

    public function test_other_staff_cannot_open_or_change_the_setup(): void
    {
        $office = $this->authorized_user(['manage school settings', 'update student']);

        $office->get(route('document-signatures.edit'))->assertForbidden();
        $office->get(route('schools.settings'))->assertOk()->assertDontSee(route('document-signatures.edit'));
        $office->get(route('document-requests.index'))->assertOk()->assertDontSee(route('document-signatures.edit'));
        Livewire::test(OfficialDocumentSignatureSettings::class)->assertForbidden();

        $this->expectException(InvalidValueException::class);
        app(ManageOfficialDocumentSignatures::class)->saveSeal(UploadedFile::fake()->image('seal.png', 100, 100), auth()->user());
    }

    public function test_an_administrator_saves_replaces_and_removes_the_seal(): void
    {
        $this->authorized_user([self::PERMISSION]);

        $settings = Livewire::test(OfficialDocumentSignatureSettings::class)
            ->call('saveSeal')
            ->assertHasErrors(['sealUpload'])
            ->set('sealUpload', UploadedFile::fake()->image('seal.png', 1200, 1200))
            ->call('saveSeal')
            ->assertHasNoErrors()
            ->assertSee('Current office seal');

        $image = OfficialDocumentSeal::query()->inSchool()->sole()->image;
        $this->assertStringStartsWith('data:image/png;base64,', $image);
        $this->assertSame([300, 300], $this->sizeOf($image));

        $settings->set('sealUpload', UploadedFile::fake()->image('seal.jpg', 200, 100))
            ->call('saveSeal')
            ->assertHasNoErrors();

        $this->assertStringStartsWith('data:image/jpeg;base64,', OfficialDocumentSeal::query()->inSchool()->sole()->image);

        $settings->call('removeSeal')->assertSee('No seal yet.');

        $this->assertSame(0, OfficialDocumentSeal::query()->count());
        $this->assertSame(3, AuditEvent::query()->where('action', AuditAction::OfficialDocumentSignatureChanged)->count());
    }

    public function test_an_administrator_adds_edits_and_removes_a_signatory(): void
    {
        $this->authorized_user([self::PERMISSION]);

        $settings = Livewire::test(OfficialDocumentSignatureSettings::class)
            ->call('saveSignatory')
            ->assertHasErrors(['name', 'designation', 'signatureUpload'])
            ->set('name', ' Anita Iyer ')
            ->set('designation', 'Founder')
            ->set('signatureUpload', UploadedFile::fake()->createWithContent('signature.html', '<script>alert(1)</script>'))
            ->call('saveSignatory')
            ->assertHasErrors(['signatureUpload'])
            ->set('signatureUpload', UploadedFile::fake()->image('signature.png', 300, 100))
            ->call('saveSignatory')
            ->assertHasNoErrors()
            ->assertSet('name', '')
            ->assertSee('Anita Iyer');

        $signatory = OfficialDocumentSignatory::query()->inSchool()->sole();
        $this->assertSame('Anita Iyer', $signatory->name);
        $this->assertArrayNotHasKey('image', $signatory->toArray());

        $settings->call('editSignatory', $signatory->id)
            ->assertSet('name', 'Anita Iyer')
            ->assertSee('leave empty to keep the current one')
            ->set('designation', 'Principal')
            ->call('saveSignatory')
            ->assertHasNoErrors()
            ->assertSet('editingId', null);

        $saved = $signatory->fresh();
        $this->assertSame('Principal', $saved->designation);
        $this->assertSame($signatory->image, $saved->image);

        $settings->call('removeSignatory', $signatory->id)->assertSee('No signatories yet.');

        $this->assertModelMissing($signatory);
        $this->assertSame(3, AuditEvent::query()->where('action', AuditAction::OfficialDocumentSignatureChanged)->count());
    }

    public function test_a_document_carries_the_chosen_signature_and_the_seal(): void
    {
        $this->capturePrinted();
        OfficialDocumentSignatory::factory()->create();
        $second = OfficialDocumentSignatory::factory()->create(['name' => 'Meera Nair', 'designation' => 'Correspondent']);
        $seal = OfficialDocumentSeal::factory()->create();
        $learner = $this->learner();
        $this->authorized_user([self::PERMISSION, 'update student']);

        $this->form($learner)
            ->assertSet('applySignature', true)
            ->assertSeeHtml(self::SIGNATURE)
            ->assertSeeHtml(self::SEAL)
            ->assertDontSeeHtml('id="signatory_name"')
            ->set('signatoryId', (string) $second->id)
            ->set('signatoryName', 'Somebody Else')
            ->assertSeeHtml('<div class="ec-signatory ec-signed">Meera Nair</div>')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertFileDownloaded();

        $this->assertSame('Meera Nair', $this->printed['signatoryName']);
        $this->assertSame('Correspondent', $this->printed['signatoryDesignation']);
        $this->assertSame($second->image, $this->printed['signatureImage']);
        $this->assertSame($seal->image, $this->printed['sealImage']);

        $event = AuditEvent::query()->where('action', AuditAction::OfficialDocumentIssued)->sole();
        $this->assertSame('Meera Nair (Correspondent)', $event->context['signature_of']);
        $this->assertTrue($event->context['seal_applied']);
    }

    public function test_an_emailed_experience_certificate_is_signed(): void
    {
        Notification::fake();
        $this->capturePrinted();
        $signatory = OfficialDocumentSignatory::factory()->create();
        OfficialDocumentSeal::factory()->create();
        $staff = $this->staff();
        $this->authorized_user([self::PERMISSION, 'update teacher']);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])
            ->assertSeeHtml(self::SIGNATURE)
            ->assertSeeHtml(self::SEAL)
            ->set('toDate', '2025-12-31')
            ->call('emailDocument')
            ->assertHasNoErrors();

        $this->assertSame($signatory->image, $this->printed['signatureImage']);
        $this->assertArrayHasKey('sealImage', $this->printed);

        $event = AuditEvent::query()->where('action', AuditAction::OfficialDocumentIssued)->sole();
        $this->assertSame('email', $event->context['delivery']);
        $this->assertSame('Anita Iyer (Founder)', $event->context['signature_of']);
    }

    public function test_the_signature_and_seal_can_be_left_off(): void
    {
        $this->capturePrinted();
        OfficialDocumentSignatory::factory()->create();
        OfficialDocumentSeal::factory()->create();
        $learner = $this->learner();
        $this->authorized_user([self::PERMISSION, 'update student']);

        $this->form($learner)
            ->set('applySignature', false)
            ->assertDontSeeHtml(self::SIGNATURE)
            ->assertDontSeeHtml(self::SEAL)
            ->assertSee('Official School Seal / Stamp')
            ->set('signatoryName', 'Ravi Kumar')
            ->call('generate')
            ->assertHasNoErrors();

        $this->assertSame('Ravi Kumar', $this->printed['signatoryName']);
        $this->assertArrayNotHasKey('signatureImage', $this->printed);
        $this->assertArrayNotHasKey('sealImage', $this->printed);

        $event = AuditEvent::query()->where('action', AuditAction::OfficialDocumentIssued)->sole();
        $this->assertArrayNotHasKey('signature_of', $event->context);
    }

    public function test_the_issuer_signs_as_themselves_by_default(): void
    {
        OfficialDocumentSignatory::factory()->create();
        $learner = $this->learner();
        $this->authorized_user([self::PERMISSION, 'update student']);
        $own = OfficialDocumentSignatory::factory()->create(['name' => auth()->user()->name]);

        $this->form($learner)
            ->assertSet('signatoryId', (string) $own->id)
            ->assertSeeHtml(self::SIGNATURE)
            ->assertSee('Official School Seal / Stamp');
    }

    public function test_a_seal_alone_keeps_the_typed_signatory(): void
    {
        $this->capturePrinted();
        OfficialDocumentSeal::factory()->create();
        $learner = $this->learner();
        $this->authorized_user([self::PERMISSION, 'update student']);

        $this->form($learner)
            ->assertSee('Apply the office seal')
            ->set('signatoryName', 'Ravi Kumar')
            ->call('generate')
            ->assertHasNoErrors();

        $this->assertSame('Ravi Kumar', $this->printed['signatoryName']);
        $this->assertArrayHasKey('sealImage', $this->printed);
        $this->assertArrayNotHasKey('signatureImage', $this->printed);
    }

    public function test_a_school_without_signatures_keeps_blank_spaces(): void
    {
        $learner = $this->learner();
        $this->authorized_user([self::PERMISSION, 'update student']);

        $this->form($learner)
            ->assertSet('applySignature', false)
            ->assertSee(route('document-signatures.edit'))
            ->assertSee('Official School Seal / Stamp')
            ->call('generate')
            ->assertHasNoErrors();
    }

    public function test_other_staff_issue_unsigned_documents_only(): void
    {
        $signatory = OfficialDocumentSignatory::factory()->create();
        OfficialDocumentSeal::factory()->create();
        $learner = $this->learner();
        $staff = $this->staff();
        $this->authorized_user(['update student', 'update teacher']);

        $this->form($learner)
            ->assertSet('applySignature', false)
            ->assertDontSeeHtml(self::SIGNATURE)
            ->assertDontSeeHtml(self::SEAL)
            ->assertDontSee('Anita Iyer')
            ->call('generate')
            ->assertHasNoErrors();

        $this->form($learner)
            ->set('signatoryId', (string) $signatory->id)
            ->set('applySignature', true)
            ->assertDontSeeHtml(self::SIGNATURE)
            ->assertDontSeeHtml(self::SEAL)
            ->call('generate')
            ->assertForbidden();

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])
            ->assertDontSeeHtml(self::SIGNATURE)
            ->set('toDate', '2025-12-31')
            ->set('applySignature', true)
            ->call('generate')
            ->assertForbidden();

        $this->assertSame(1, AuditEvent::query()->where('action', AuditAction::OfficialDocumentIssued)->count());
    }

    public function test_signatures_of_another_school_stay_out_of_reach(): void
    {
        $other = School::factory()->create();
        $theirs = OfficialDocumentSignatory::factory()->create(['school_id' => $other->id, 'name' => 'Other Principal']);
        OfficialDocumentSeal::factory()->create(['school_id' => $other->id]);
        $learner = $this->learner();
        $this->authorized_user([self::PERMISSION, 'update student']);

        Livewire::test(OfficialDocumentSignatureSettings::class)
            ->assertDontSee('Other Principal')
            ->assertSee('No seal yet.')
            ->call('removeSeal')
            ->call('removeSignatory', $theirs->id)
            ->assertNotFound();

        Livewire::test(OfficialDocumentSignatureSettings::class)
            ->call('editSignatory', $theirs->id)
            ->assertNotFound();

        $this->form($learner)->assertSet('applySignature', false);

        OfficialDocumentSignatory::factory()->create();

        $this->form($learner)
            ->set('signatoryId', (string) $theirs->id)
            ->assertDontSeeHtml(self::SIGNATURE)
            ->assertDontSeeHtml(self::SEAL)
            ->call('generate')
            ->assertHasErrors(['signatoryId']);

        $this->assertModelExists($theirs);
        $this->assertSame(1, OfficialDocumentSeal::query()->inSchool($other)->count());
    }

    public function test_a_signatory_removed_meanwhile_stops_the_document(): void
    {
        $signatory = OfficialDocumentSignatory::factory()->create();
        $learner = $this->learner();
        $this->authorized_user([self::PERMISSION, 'update student']);
        $form = $this->form($learner);

        $signatory->delete();

        $form->call('generate')
            ->assertHasErrors(['applySignature'])
            ->assertSet('applySignature', false)
            ->call('generate')
            ->assertHasNoErrors();
    }

    private function capturePrinted(): void
    {
        View::composer(['print.official-document', 'print.experience-certificate'], function ($view): void {
            $data = $view->getData();
            $this->printed = $data['document'] ?? $data['certificate'];
        });
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function sizeOf(string $image): array
    {
        $size = getimagesizefromstring(base64_decode(Str::after($image, ',')));

        return [$size[0], $size[1]];
    }

    private function role(string $name): Role
    {
        return Role::query()->whereNull('school_id')->where('name', $name)->firstOrFail()->refresh();
    }

    private function form(User $person): Testable
    {
        return Livewire::test(OfficialDocumentForm::class, ['person' => $person, 'template' => Template::BonafideCertificate->value]);
    }

    private function learner(): User
    {
        return StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;
    }

    private function staff(): User
    {
        $school = $this->workingSchool();
        $staff = $this->memberOf($school, User::factory()->create(['name' => 'Kavya Raman']));
        $staff->assignRole('teacher');
        StaffProfile::factory()->create([
            'school_id' => $school->id,
            'user_id' => $staff->id,
            'job_title' => 'Teacher',
            'employment_type' => EmploymentType::FullTime,
            'joined_on' => '2025-01-01',
        ]);

        return $staff;
    }
}
