<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_fee_templates', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name');
            $table->string('fee_kind');
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->unsignedInteger('hourly_rate_paise')->nullable();
            $table->unsignedSmallInteger('included_minutes_per_day')->nullable();
            $table->unsignedSmallInteger('grace_minutes')->default(0);
            $table->unsignedSmallInteger('gst_rate_bps')->nullable();
            $table->string('hsn_sac')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'program_id', 'is_active']);
        });

        Schema::create('student_fee_ledger_entries', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('program_participation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('program_fee_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entry_type');
            $table->unsignedBigInteger('amount_paise');
            $table->string('description');
            $table->date('effective_on');
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->json('gst_meta')->nullable();
            $table->json('context')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'student_record_id', 'effective_on'], 'fee_ledger_campus_child_date_idx');
            $table->index(['program_participation_id', 'entry_type'], 'fee_ledger_participation_type_idx');
        });

        Schema::create('student_fee_receipt_sequences', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedSmallInteger('financial_year_start');
            $table->unsignedInteger('next_number')->default(1);
            $table->timestamps();

            $table->unique(['school_id', 'financial_year_start'], 'fee_receipt_seq_campus_fy_unique');
        });

        Schema::create('student_fee_receipts', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('operating_entity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('ledger_entry_id')->constrained('student_fee_ledger_entries')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('receipt_number');
            $table->unsignedSmallInteger('financial_year_start');
            $table->unsignedBigInteger('amount_paise');
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            $table->unsignedSmallInteger('gst_rate_bps')->nullable();
            $table->unsignedBigInteger('gst_paise')->nullable();
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'receipt_number'], 'fee_receipt_campus_number_unique');
        });

        Schema::table('student_fee_ledger_entries', static function (Blueprint $table): void {
            $table->foreign('reversal_of_id')->references('id')->on('student_fee_ledger_entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_fee_ledger_entries', static function (Blueprint $table): void {
            $table->dropForeign(['reversal_of_id']);
        });

        Schema::dropIfExists('student_fee_receipts');
        Schema::dropIfExists('student_fee_receipt_sequences');
        Schema::dropIfExists('student_fee_ledger_entries');
        Schema::dropIfExists('program_fee_templates');
    }
};