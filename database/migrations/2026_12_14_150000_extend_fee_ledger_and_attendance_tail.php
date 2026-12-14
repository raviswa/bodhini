<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_fee_templates', static function (Blueprint $table): void {
            $table->unsignedSmallInteger('sessions_per_pack')->nullable()->after('amount_paise');
            $table->unsignedTinyInteger('term_bill_month')->nullable()->after('sessions_per_pack');
        });

        Schema::create('program_fee_discount_rules', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('program_fee_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('rule_kind');
            $table->unsignedInteger('value');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['program_id', 'is_active'], 'fee_discount_prog_active_idx');
        });

        Schema::create('student_program_fee_overrides', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedBigInteger('program_participation_id');
            $table->unsignedBigInteger('program_fee_template_id')->nullable();
            $table->unsignedBigInteger('amount_paise')->nullable();
            $table->unsignedSmallInteger('percent_discount_bps')->nullable();
            $table->boolean('waive')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['program_participation_id', 'program_fee_template_id'],
                'fee_override_place_template_unique',
            );

            $table->foreign('program_participation_id', 'fee_override_part_fk')
                ->references('id')->on('program_participations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('program_fee_template_id', 'fee_override_tpl_fk')
                ->references('id')->on('program_fee_templates')->nullOnDelete();
        });

        Schema::create('student_fee_payment_schedules', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('program_participation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label');
            $table->date('due_on');
            $table->unsignedBigInteger('amount_paise');
            $table->string('status')->default('pending');
            $table->foreignId('paid_ledger_entry_id')->nullable()->constrained('student_fee_ledger_entries')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_record_id', 'due_on'], 'fee_schedule_child_due_idx');
        });

        Schema::create('program_participation_session_balances', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedBigInteger('program_participation_id');
            $table->unsignedBigInteger('program_fee_template_id');
            $table->unsignedSmallInteger('sessions_remaining');
            $table->unsignedSmallInteger('sessions_purchased');
            $table->timestamp('purchased_at');
            $table->timestamps();

            $table->index(['program_participation_id', 'program_fee_template_id'], 'session_bal_place_tpl_idx');

            $table->foreign('program_participation_id', 'sess_bal_part_fk')
                ->references('id')->on('program_participations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('program_fee_template_id', 'sess_bal_tpl_fk')
                ->references('id')->on('program_fee_templates')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_participation_session_balances');
        Schema::dropIfExists('student_fee_payment_schedules');
        Schema::dropIfExists('student_program_fee_overrides');
        Schema::dropIfExists('program_fee_discount_rules');

        Schema::table('program_fee_templates', static function (Blueprint $table): void {
            $table->dropColumn(['sessions_per_pack', 'term_bill_month']);
        });
    }
};