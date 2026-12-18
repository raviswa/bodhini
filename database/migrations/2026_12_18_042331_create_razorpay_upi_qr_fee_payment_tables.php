<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_payment_settings', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('razorpay_upi_qr_enabled')->default(false);
            $table->text('razorpay_key_id')->nullable();
            $table->text('razorpay_key_secret')->nullable();
            $table->text('razorpay_webhook_secret')->nullable();
            $table->boolean('static_upa_enabled')->default(false);
            $table->string('static_upa_vpa', 100)->nullable();
            $table->string('static_upa_payee_name', 100)->nullable();
            $table->unsignedSmallInteger('qr_validity_minutes')->default(15);
            $table->unsignedSmallInteger('order_hold_minutes')->default(45);
            $table->unsignedSmallInteger('pending_grace_minutes')->default(10);
            $table->unsignedSmallInteger('max_qr_reissues')->default(5);
            $table->unsignedSmallInteger('late_review_minutes')->default(30);
            $table->timestamps();
        });

        Schema::create('fee_payment_orders', static function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount_paise');
            $table->string('currency', 3)->default('INR');
            $table->string('upi_payment_status', 32)->default('created');
            $table->timestamp('hold_expires_at')->nullable();
            $table->unsignedBigInteger('active_qr_id')->nullable();
            $table->unsignedSmallInteger('qr_reissue_count')->default(0);
            $table->timestamp('pending_grace_until')->nullable();
            $table->timestamp('late_review_until')->nullable();
            $table->foreignId('confirmed_receipt_id')->nullable()->constrained('student_fee_receipts')->nullOnDelete();
            $table->timestamp('paid_notified_at')->nullable();
            $table->timestamp('reminded_at_10m')->nullable();
            $table->timestamp('reminded_at_hold_minus_15m')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'upi_payment_status'], 'fee_payment_orders_school_status_idx');
            $table->index(['school_id', 'student_record_id', 'upi_payment_status'], 'fee_payment_orders_enrollment_status_idx');
        });

        Schema::create('upi_qr_codes', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_payment_order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32)->default('razorpay');
            $table->string('provider_qr_ref', 64);
            $table->string('status', 16)->default('active');
            $table->unsignedBigInteger('payment_amount_paise');
            $table->timestamp('close_by');
            $table->string('image_url', 2048)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_qr_ref'], 'upi_qr_codes_provider_ref_unique');
            $table->index(['fee_payment_order_id', 'status'], 'upi_qr_codes_order_status_idx');
        });

        Schema::table('fee_payment_orders', static function (Blueprint $table): void {
            $table->foreign('active_qr_id')->references('id')->on('upi_qr_codes')->nullOnDelete();
        });

        Schema::create('upi_payments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_payment_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('upi_qr_code_id')->nullable()->constrained('upi_qr_codes')->nullOnDelete();
            $table->string('provider', 32)->default('razorpay');
            $table->string('provider_txn_id', 64);
            $table->string('rank', 16)->default('pending');
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->unsignedBigInteger('fee_paise')->nullable();
            $table->unsignedBigInteger('net_paise')->nullable();
            $table->string('utr', 64)->nullable();
            $table->string('payer_vpa_masked', 100)->nullable();
            $table->boolean('is_duplicate')->default(false);
            $table->boolean('is_late')->default(false);
            $table->boolean('is_mismatch')->default(false);
            $table->boolean('is_manual')->default(false);
            $table->unsignedTinyInteger('sole_success_marker')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_txn_id'], 'upi_payments_provider_txn_unique');
            $table->unique(['fee_payment_order_id', 'sole_success_marker'], 'upi_payments_sole_success_unique');
            $table->index(['fee_payment_order_id', 'rank'], 'upi_payments_order_rank_idx');
        });

        Schema::create('upi_refunds', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_payment_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('upi_payment_id')->constrained('upi_payments')->cascadeOnDelete();
            $table->string('provider', 32)->default('razorpay');
            $table->string('provider_refund_id', 64)->nullable();
            $table->string('reason', 32);
            $table->string('status', 16)->default('initiated');
            $table->unsignedBigInteger('amount_paise');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'attempts'], 'upi_refunds_status_attempts_idx');
        });

        Schema::create('upi_unmatched_payments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32)->default('razorpay');
            $table->string('provider_event_id', 64)->nullable();
            $table->string('provider_txn_id', 64)->nullable();
            $table->string('provider_qr_ref', 64)->nullable();
            $table->string('event_type', 64)->nullable();
            $table->json('payload');
            $table->timestamps();

            $table->index(['school_id', 'created_at'], 'upi_unmatched_school_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('fee_payment_orders', static function (Blueprint $table): void {
            $table->dropForeign(['active_qr_id']);
        });

        Schema::dropIfExists('upi_unmatched_payments');
        Schema::dropIfExists('upi_refunds');
        Schema::dropIfExists('upi_payments');
        Schema::dropIfExists('upi_qr_codes');
        Schema::dropIfExists('fee_payment_orders');
        Schema::dropIfExists('school_payment_settings');
    }
};
