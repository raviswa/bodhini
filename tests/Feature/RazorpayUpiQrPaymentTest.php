<?php

namespace Tests\Feature;

use App\Actions\Finance\ApplyUpiPayment;
use App\Actions\Finance\CreateFeePaymentOrder;
use App\Actions\Finance\IssueFeePaymentQr;
use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\StudentFeeLedgerEntryType;
use App\Enums\UpiPaymentRank;
use App\Jobs\ProcessRazorpayUpiWebhook;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use App\Models\StudentRecord;
use App\Models\UpiPayment;
use App\Models\UpiUnmatchedPayment;
use App\Models\User;
use App\Services\Finance\Razorpay\FakeRazorpayQrClient;
use App\Services\Finance\StudentFeeBalance;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RazorpayUpiQrPaymentTest extends TestCase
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
        $this->enableRazorpay($school->id);
        $this->authorized_user(['record programme fee payment']);
        $staff = auth()->user();
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create();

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

    public function test_issuing_a_qr_stores_provider_ref_and_image_url(): void
    {
        [, , $order] = $this->orderWithDue();

        $qr = app(IssueFeePaymentQr::class)->issue($order);

        $this->assertNotEmpty($qr->provider_qr_ref);
        $this->assertNotEmpty($qr->image_url);
        $this->assertSame(FeePaymentOrderStatus::AwaitingPayment, $order->fresh()->upi_payment_status);
        $this->assertSame(1, $order->fresh()->qr_reissue_count);
        $this->assertNotNull($order->fresh()->hold_expires_at);
    }

    public function test_a_successful_payment_posts_the_ledger_once(): void
    {
        [$enrollment, , $order] = $this->orderWithDue(15_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);

        app(ApplyUpiPayment::class)->apply($order->fresh(), [
            'provider_txn_id' => 'pay_success_1',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 15_000,
            'fee_paise' => 200,
            'utr' => 'UTR123456',
            'payer_vpa' => 'parent@okaxis',
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $order->refresh();

        $this->assertSame(FeePaymentOrderStatus::Paid, $order->upi_payment_status);
        $this->assertNotNull($order->confirmed_receipt_id);
        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment->fresh()));

        $payment = UpiPayment::query()->where('provider_txn_id', 'pay_success_1')->firstOrFail();
        $this->assertSame(1, $payment->sole_success_marker);
        $this->assertSame('pa***@okaxis', $payment->payer_vpa_masked);
        $this->assertSame(14_800, $payment->net_paise);
    }

    public function test_a_second_success_on_a_paid_order_is_a_duplicate_refund(): void
    {
        [, , $order] = $this->orderWithDue(10_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);
        $apply = app(ApplyUpiPayment::class);

        $apply->apply($order->fresh(), [
            'provider_txn_id' => 'pay_first',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 10_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $apply->apply($order->fresh(), [
            'provider_txn_id' => 'pay_second',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 10_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $duplicate = UpiPayment::query()->where('provider_txn_id', 'pay_second')->firstOrFail();

        $this->assertTrue($duplicate->is_duplicate);
        $this->assertSame(FeePaymentOrderStatus::Paid, $order->fresh()->upi_payment_status);
        $this->assertSame(1, $order->fresh()->refunds()->count());
        $this->assertNotEmpty(app(FakeRazorpayQrClient::class)->refunds);
    }

    public function test_duplicate_webhook_delivery_keeps_one_success_row(): void
    {
        [, , $order] = $this->orderWithDue(10_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);
        $apply = app(ApplyUpiPayment::class);
        $payload = [
            'provider_txn_id' => 'pay_same',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 10_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ];

        $apply->apply($order->fresh(), $payload);
        $apply->apply($order->fresh(), $payload);
        $apply->apply($order->fresh(), array_merge($payload, ['rank' => UpiPaymentRank::Pending]));

        $this->assertSame(1, UpiPayment::query()->where('provider_txn_id', 'pay_same')->count());
        $this->assertSame(FeePaymentOrderStatus::Paid, $order->fresh()->upi_payment_status);
        $this->assertSame(UpiPaymentRank::Success, UpiPayment::query()->where('provider_txn_id', 'pay_same')->firstOrFail()->rank);
    }

    public function test_webhook_with_bad_signature_is_refused(): void
    {
        $school = $this->workingSchool();
        $this->enableRazorpay($school->id);

        $this->call(
            'POST',
            route('webhooks.razorpay', $school),
            [],
            [],
            [],
            [
                'HTTP_X_RAZORPAY_SIGNATURE' => 'bad',
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['event' => 'payment.captured', 'created_at' => now()->timestamp], JSON_THROW_ON_ERROR),
        )->assertUnauthorized();
    }

    public function test_valid_webhook_is_queued_and_unknown_order_is_stored_unmatched(): void
    {
        Queue::fake();
        $school = $this->workingSchool();
        $settings = $this->enableRazorpay($school->id);
        $body = json_encode([
            'id' => 'evt_1',
            'event' => 'payment.captured',
            'created_at' => now()->timestamp,
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_unknown',
                        'amount' => 1000,
                        'status' => 'captured',
                        'notes' => ['app' => 'upi_qr', 'booking_id' => '01UNKNOWNORDERID000000000'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, (string) $settings->razorpay_webhook_secret);

        $this->call(
            'POST',
            route('webhooks.razorpay', $school),
            [],
            [],
            [],
            [
                'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $body,
        )->assertOk();

        Queue::assertPushed(ProcessRazorpayUpiWebhook::class);

        (new ProcessRazorpayUpiWebhook($school->id, json_decode($body, true, 512, JSON_THROW_ON_ERROR)))
            ->handle(app(ApplyUpiPayment::class));

        $this->assertSame(1, UpiUnmatchedPayment::query()->where('school_id', $school->id)->count());
    }

    public function test_short_pay_goes_to_review_and_is_refunded(): void
    {
        [, , $order] = $this->orderWithDue(10_000);
        $qr = app(IssueFeePaymentQr::class)->issue($order);

        app(ApplyUpiPayment::class)->apply($order->fresh(), [
            'provider_txn_id' => 'pay_short',
            'rank' => UpiPaymentRank::Success,
            'amount_paise' => 5_000,
            'provider_qr_ref' => $qr->provider_qr_ref,
        ]);

        $this->assertSame(FeePaymentOrderStatus::NeedsReview, $order->fresh()->upi_payment_status);
        $this->assertSame(1, $order->fresh()->refunds()->count());
        $this->assertNull($order->fresh()->confirmed_receipt_id);
    }
}
