<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('static_upa_payment_claims', static function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount_paise');
            $table->string('utr', 64);
            $table->string('screenshot_path', 2048)->nullable();
            $table->string('status', 32)->default('pending');
            $table->foreignId('matched_statement_line_id')->nullable();
            $table->foreignId('confirmed_receipt_id')->nullable()->constrained('student_fee_receipts')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'utr'], 'static_upa_claims_school_utr_unique');
            $table->index(['school_id', 'status'], 'static_upa_claims_school_status_idx');
        });

        Schema::create('bank_statement_uploads', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('file_path', 2048);
            $table->string('original_name', 255)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('uploaded');
            $table->unsignedInteger('line_count')->default(0);
            $table->unsignedInteger('matched_count')->default(0);
            $table->timestamp('matched_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'period_start', 'period_end'], 'bank_statement_uploads_school_period_idx');
        });

        Schema::create('bank_statement_lines', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_statement_upload_id')->constrained()->cascadeOnDelete();
            $table->date('txn_date')->nullable();
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->string('utr', 64)->nullable();
            $table->string('narration', 500)->nullable();
            $table->json('raw')->nullable();
            $table->foreignId('matched_claim_id')->nullable()->constrained('static_upa_payment_claims')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'utr'], 'bank_statement_lines_school_utr_idx');
        });

        Schema::table('static_upa_payment_claims', static function (Blueprint $table): void {
            $table->foreign('matched_statement_line_id')
                ->references('id')
                ->on('bank_statement_lines')
                ->nullOnDelete();
        });

        Schema::create('school_statement_nudge_states', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->date('week_starting');
            $table->timestamp('last_nudged_at')->nullable();
            $table->unsignedSmallInteger('nudge_count')->default(0);
            $table->timestamp('cleared_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'week_starting'], 'school_statement_nudge_school_week_unique');
        });
    }

    public function down(): void
    {
        Schema::table('static_upa_payment_claims', static function (Blueprint $table): void {
            $table->dropForeign(['matched_statement_line_id']);
        });

        Schema::dropIfExists('school_statement_nudge_states');
        Schema::dropIfExists('bank_statement_lines');
        Schema::dropIfExists('bank_statement_uploads');
        Schema::dropIfExists('static_upa_payment_claims');
    }
};
