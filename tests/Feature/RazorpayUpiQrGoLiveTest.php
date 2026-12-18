<?php

namespace Tests\Feature;

use App\Actions\Finance\AcceptLateUpiPayment;
use App\Actions\Finance\ApplyUpiPayment;
use App\Actions\Finance\CreateFeePaymentOrder;
use App\Actions\Finance\InitiateUpiRefund;
use App\Actions\Finance\IssueFeePaymentQr;
use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Actions\Finance\RecordStudentFeePayment;
use App\Actions\Identity\ChangeGuardianLink;
use App\Console\Commands\SweepLateUpiPayments;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\StudentFeeLedgerEntryType;
use App\Enums\UpiPaymentRank;
use App\Enums\UpiRefundReason;
use App\Models\Autom8OutboxEvent;
use App\Models\FeePaymentOrder;
use App\Models\Organization;
use App\Models\SchoolPaymentSetting;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\UpiPayment;
use App\Models\User;
use App\Services\Finance\Razorpay\FakeRazorpayQrClient;
use App\Services\Finance\StudentFeeBalance;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RazorpayUpiQrGoLiveTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function enableRazorpay(int $schoolId): SchoolPaymentSetting
    {
        return SchoolPaymentSetting::query()->updateOrCreate(
            ['school_id' => $schoolId],
            [
                'razorpay_upi_qr_enabled' => true,
                'razorpay_key_id' => 'rzp_test_key',
                'razorpay_key_secret' => 'rzp_test_secret',
                'razorpay_webhook_secret' => 'whsec_test_secret',
            ],
        );
    }

    /**
     * @return array{0: StudentRecord, 1: User, 2: FeePaymentOrder}
     */
    private function orderWithDue(int $amountPaise = 15_000): array
    {
        $school = $this->workingSchool();

        if ($school->organization_id === null) {
            $school->update(['organization_id' => Organization::factory()->create()->id]);
            $school->refresh();
        }

        TenantWhatsappChannel::factory()
            ->forOrganization($school->organization)
            ->connected()
            ->create([
                'school_id' => $school->id,
                'campus_key' => $school->public_id,
                'autom8_channel_id' => (string) Str::ulid(),
            ]);

        $this->enableRazorpay($school->id);
        $this->authorized_user(['record programme fee payment']);
        $staff = auth()->user();
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919876543210']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $staff);

        app(PostStudentFeeLedgerEntry::class)->post(
            enrollment: $enrollment,
            entryType: StudentFeeLedgerEntryType::Charge,
            amountPaise: $amountPaise,
            description: 'Term fee',
            actor: $staff,
        );

        $order = app(CreateFeePaymentOrder::class)->create($enrollment, $guardian, $amountPaise);

        return [$enrollment, $guardian, $order];
    }

    public function test_overpay_posts_ledger_and_refunds_excess(): void
    {
        [$enrollment, , $order] = $this->orderWithDue(10_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);

        app(ApplyUpiPayment::class)->apply($order->fresh(), [
            'provider_txn_id' => 'pay_over',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 12_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $this->assertSame(FeePaymentOrderStatus::Paid, $order->fresh()->upi_payment_status);
        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment->fresh()));
        $this->assertSame(1, $order->fresh()->refunds()->count());
        $this->assertSame(2_000, $order->fresh()->refunds()->first()->amount_paise);
    }

    public function test_pay_after_expiry_then_accept_posts_ledger(): void
    {
        [$enrollment, , $order] = $this->orderWithDue(10_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);
        $order->forceFill([
            'upi_payment_status' => FeePaymentOrderStatus::Expired,
            'hold_expires_at' => now()->subMinute(),
        ])->save();

        app(ApplyUpiPayment::class)->apply($order->fresh(), [
            'provider_txn_id' => 'pay_late',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 10_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $this->assertSame(FeePaymentOrderStatus::PaidAfterExpiry, $order->fresh()->upi_payment_status);
        $this->assertSame(10_000, app(StudentFeeBalance::class)->owedPaise($enrollment->fresh()));

        app(AcceptLateUpiPayment::class)->accept($order->fresh(), auth()->user());

        $this->assertSame(FeePaymentOrderStatus::Paid, $order->fresh()->upi_payment_status);
        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment->fresh()));
    }

    public function test_late_auto_refund_after_review_window(): void
    {
        [, , $order] = $this->orderWithDue(10_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);
        $order->forceFill([
            'upi_payment_status' => FeePaymentOrderStatus::Expired,
            'hold_expires_at' => now()->subMinute(),
        ])->save();

        app(ApplyUpiPayment::class)->apply($order->fresh(), [
            'provider_txn_id' => 'pay_late_auto',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 10_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $order->forceFill(['late_review_until' => now()->subMinute()])->save();

        $this->artisan(SweepLateUpiPayments::class)->assertSuccessful();

        $this->assertNotEmpty(app(FakeRazorpayQrClient::class)->refunds);
        $this->assertTrue(
            in_array($order->fresh()->upi_payment_status, [
                FeePaymentOrderStatus::RefundInitiated,
                FeePaymentOrderStatus::Refunded,
            ], true),
        );
    }

    public function test_manual_cash_clears_dues_and_cancels_open_order(): void
    {
        [$enrollment, , $order] = $this->orderWithDue(10_000);
        app(IssueFeePaymentQr::class)->issue($order);

        app(RecordStudentFeePayment::class)->record(
            enrollment: $enrollment,
            amountPaise: 10_000,
            paymentMethod: 'cash',
            reference: 'DESK-1',
            actor: auth()->user(),
        );

        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment->fresh()));
        $this->assertSame(FeePaymentOrderStatus::Cancelled, $order->fresh()->upi_payment_status);
        $this->assertSame(1, Autom8OutboxEvent::query()->where('event_type', 'fee_receipt_issued')->count());
    }

    public function test_successful_razorpay_payment_queues_receipt_once(): void
    {
        [, , $order] = $this->orderWithDue(10_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);

        app(ApplyUpiPayment::class)->apply($order->fresh(), [
            'provider_txn_id' => 'pay_notify',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 10_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $this->assertSame(1, Autom8OutboxEvent::query()->where('event_type', 'fee_receipt_issued')->count());
        $this->assertNotNull($order->fresh()->paid_notified_at);
    }

    public function test_manual_upi_payment_row_is_never_auto_refunded(): void
    {
        [, , $order] = $this->orderWithDue(10_000);
        app(IssueFeePaymentQr::class)->issue($order);

        $payment = UpiPayment::query()->create([
            'school_id' => $order->school_id,
            'fee_payment_order_id' => $order->id,
            'provider' => 'razorpay',
            'provider_txn_id' => 'manual_1',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 10_000,
            'is_manual' => true,
            'sole_success_marker' => 1,
        ]);

        $this->expectExceptionMessage('A manual payment cannot be refunded through Razorpay.');

        app(InitiateUpiRefund::class)->initiate(
            $payment,
            UpiRefundReason::Duplicate,
        );
    }
}
