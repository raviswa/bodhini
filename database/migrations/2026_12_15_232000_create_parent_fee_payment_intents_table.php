<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_fee_payment_intents', static function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_paise');
            $table->string('currency', 3)->default('INR');
            $table->string('provider', 32);
            $table->string('provider_order_id', 64)->unique();
            $table->string('status', 16)->default('created');
            $table->foreignId('confirmed_receipt_id')->nullable()->constrained('student_fee_receipts')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['school_id', 'student_record_id', 'status'], 'parent_fee_intents_school_enrollment_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_fee_payment_intents');
    }
};
