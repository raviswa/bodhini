<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('program_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday')->nullable()->comment('0=Sunday … 6=Saturday; null = every day');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['program_id', 'is_active'], 'program_sessions_program_active_idx');
            $table->index(['school_id', 'weekday'], 'program_sessions_school_weekday_idx');
        });

        Schema::create('attendance_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('program_participation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('programme_scope_key', 80);
            $table->foreignId('credential_id')->nullable()->constrained('id_credentials')->nullOnDelete();
            $table->string('event_type', 40);
            $table->string('source', 40)->default('manual');
            $table->timestamp('recorded_at');
            $table->timestamp('received_at')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->uuid('client_event_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['organization_id', 'client_event_id'], 'attendance_events_org_client_unique');
            $table->index(['school_id', 'subject_type', 'subject_id', 'recorded_at'], 'attendance_events_subject_time_idx');
            $table->index(['school_id', 'programme_scope_key', 'recorded_at'], 'attendance_events_scope_time_idx');
        });

        Schema::create('attendance_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('programme_scope_key', 80);
            $table->date('attended_on');
            $table->string('mode_snapshot', 30)->default('in_out');
            $table->string('status', 40)->default('not_recorded');
            $table->timestamp('first_in_at')->nullable();
            $table->timestamp('last_out_at')->nullable();
            $table->unsignedInteger('total_minutes')->default(0);
            $table->timestamp('open_check_in_at')->nullable();
            $table->foreignId('derived_from_event_id')->nullable()->constrained('attendance_events')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['school_id', 'subject_type', 'subject_id', 'attended_on', 'programme_scope_key'],
                'attendance_days_scope_unique'
            );
            $table->index(['school_id', 'program_id', 'attended_on'], 'attendance_days_program_day_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_days');
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('program_sessions');
    }
};
