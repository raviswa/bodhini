<?php

namespace Tests\Feature;

use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\ParentApi\ConfirmParentFeePayment;
use App\Enums\AuditAction;
use App\Enums\ParentFeePaymentIntentStatus;
use App\Enums\StudentFeeLedgerEntryType;
use App\Models\AuditEvent;
use App\Models\ParentFeePaymentIntent;
use App\Models\StudentFeeReceipt;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Finance\StudentFeeBalance;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentPaymentsApiTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: StudentRecord}
     */
    private function guardianWithChild(int $owedPaise = 0): array
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $guardian = User::factory()->create(['phone' => '+919888877766']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);

        $staff = $this->memberOf($this->workingSchool());
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $staff);

        if ($owedPaise > 0) {
            app(PostStudentFeeLedgerEntry::class)->post(
                enrollment: $enrollment,
                entryType: StudentFeeLedgerEntryType::Charge,
                amountPaise: $owedPaise,
                description: 'Term fee',
                actor: $staff,
            );
        }

        return [$guardian, $enrollment];
    }

    public function test_guardian_can_create_intent_when_dues_exist(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(120_000);
        Sanctum::actingAs($guardian, ['parent-api']);

        $response = $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent');

        $response->assertCreated()
            ->assertJsonPath('data.amount_paise', 120_000)
            ->assertJsonPath('data.currency', 'INR')
            ->assertJsonPath('data.status', 'created');

        $intent = ParentFeePaymentIntent::query()->where('public_id', $response->json('data.id'))->firstOrFail();

        $this->assertSame($enrollment->id, $intent->student_record_id);
        $this->assertSame($guardian->id, $intent->guardian_user_id);
        $this->assertSame($response->json('data.provider_order_id'), $intent->provider_order_id);
        $this->assertTrue(AuditEvent::query()->where('action', AuditAction::ParentFeePaymentIntentCreated)->exists());
    }

    public function test_guardian_can_create_partial_intent_but_not_more_than_owed(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(100_000);
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent', ['amount_paise' => 40_000])
            ->assertCreated()
            ->assertJsonPath('data.amount_paise', 40_000);

        $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent', ['amount_paise' => 100_001])
            ->assertUnprocessable();
    }

    public function test_zero_balance_cannot_create_intent(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'There are no fees due for this child.');

        $this->assertSame(0, ParentFeePaymentIntent::query()->count());
    }

    public function test_guardian_cannot_create_intent_for_another_family(): void
    {
        [$guardian] = $this->guardianWithChild();
        $other = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/children/'.$other->id.'/payments/intent')->assertNotFound();
    }

    public function test_confirm_posts_receipt_and_zeroes_balance(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(120_000);
        Sanctum::actingAs($guardian, ['parent-api']);

        $intentId = $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent')->json('data.id');

        $response = $this->postJson('/api/v1/payments/'.$intentId.'/confirm');

        $response->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.receipt.amount_paise', 120_000);

        $intent = ParentFeePaymentIntent::query()->where('public_id', $intentId)->firstOrFail();
        $receipt = StudentFeeReceipt::query()->findOrFail($intent->confirmed_receipt_id);

        $this->assertSame(ParentFeePaymentIntentStatus::Confirmed, $intent->status);
        $this->assertSame('razorpay', $receipt->payment_method);
        $this->assertSame($intent->provider_order_id, $receipt->payment_reference);
        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment));
        $this->assertTrue(AuditEvent::query()->where('action', AuditAction::ParentFeePaymentConfirmed)->exists());
    }

    public function test_partial_confirm_reduces_balance(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(100_000);
        Sanctum::actingAs($guardian, ['parent-api']);

        $intentId = $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent', ['amount_paise' => 30_000])
            ->json('data.id');

        $this->postJson('/api/v1/payments/'.$intentId.'/confirm')->assertOk();

        $this->assertSame(70_000, app(StudentFeeBalance::class)->owedPaise($enrollment));
    }

    public function test_double_confirm_is_idempotent(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(120_000);
        Sanctum::actingAs($guardian, ['parent-api']);

        $intentId = $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent')->json('data.id');

        $first = $this->postJson('/api/v1/payments/'.$intentId.'/confirm')->assertOk();
        $second = $this->postJson('/api/v1/payments/'.$intentId.'/confirm')->assertOk();

        $this->assertSame($first->json('data.receipt.id'), $second->json('data.receipt.id'));
        $this->assertSame(1, StudentFeeReceipt::query()->where('student_record_id', $enrollment->id)->count());
        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment));
    }

    public function test_confirm_reuses_receipt_already_issued_for_the_provider_order(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(120_000);
        Sanctum::actingAs($guardian, ['parent-api']);

        $intentId = $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent')->json('data.id');
        $intent = ParentFeePaymentIntent::query()->where('public_id', $intentId)->firstOrFail();

        $first = app(ConfirmParentFeePayment::class)->confirm($intent, $guardian);

        // A lost status update must not post a second payment for the same order.
        $intent->forceFill(['status' => ParentFeePaymentIntentStatus::Created, 'confirmed_receipt_id' => null])->save();

        $second = app(ConfirmParentFeePayment::class)->confirm($intent->refresh(), $guardian);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, StudentFeeReceipt::query()->where('student_record_id', $enrollment->id)->count());
    }

    public function test_expired_intent_cannot_be_confirmed(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(120_000);
        Sanctum::actingAs($guardian, ['parent-api']);

        $intentId = $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent')->json('data.id');
        ParentFeePaymentIntent::query()->where('public_id', $intentId)->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/api/v1/payments/'.$intentId.'/confirm')->assertUnprocessable();

        $this->assertSame(120_000, app(StudentFeeBalance::class)->owedPaise($enrollment));
    }

    public function test_another_guardian_cannot_confirm_the_intent(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(120_000);
        Sanctum::actingAs($guardian, ['parent-api']);
        $intentId = $this->postJson('/api/v1/children/'.$enrollment->id.'/payments/intent')->json('data.id');

        $stranger = User::factory()->create(['phone' => '+919900011122']);
        $stranger->assignRole('parent');
        $stranger->parentRecord()->create(['user_id' => $stranger->id]);
        Sanctum::actingAs($stranger, ['parent-api']);

        $this->postJson('/api/v1/payments/'.$intentId.'/confirm')->assertNotFound();
    }
}
