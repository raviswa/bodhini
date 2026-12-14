<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batches, waitlists, instructors, and session links for academy programmes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->unique(['program_id', 'name']);
            $table->index(['school_id', 'is_active']);
        });

        Schema::create('program_batch_waitlist_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('requested_at')->useCurrent();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['program_batch_id', 'status']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('program_batch_instructors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('lead');
            $table->timestamps();

            $table->unique(['program_batch_id', 'user_id']);
            $table->index(['school_id', 'user_id']);
        });

        Schema::table('program_participations', function (Blueprint $table): void {
            $table->foreignId('program_batch_id')->nullable()->after('program_id')->constrained()->nullOnDelete();
        });

        Schema::table('program_sessions', function (Blueprint $table): void {
            $table->foreignId('program_batch_id')->nullable()->after('program_id')->constrained()->nullOnDelete();
            $table->foreignId('facility_id')->nullable()->after('program_batch_id')->constrained()->nullOnDelete();
        });

        $this->backfillDefaultBatches();
    }

    public function down(): void
    {
        Schema::table('program_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('facility_id');
            $table->dropConstrainedForeignId('program_batch_id');
        });

        Schema::table('program_participations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('program_batch_id');
        });

        Schema::dropIfExists('program_batch_instructors');
        Schema::dropIfExists('program_batch_waitlist_entries');
        Schema::dropIfExists('program_batches');
    }

    private function backfillDefaultBatches(): void
    {
        $now = now();

        foreach (DB::table('programs')->orderBy('id')->cursor() as $program) {
            $batchId = DB::table('program_batches')->insertGetId([
                'school_id' => $program->school_id,
                'program_id' => $program->id,
                'name' => 'Default',
                'capacity' => null,
                'is_active' => true,
                'starts_on' => null,
                'ends_on' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('program_participations')
                ->where('program_id', $program->id)
                ->whereNull('program_batch_id')
                ->update(['program_batch_id' => $batchId]);

            DB::table('program_sessions')
                ->where('program_id', $program->id)
                ->whereNull('program_batch_id')
                ->update(['program_batch_id' => $batchId]);
        }
    }
};
