<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_settings', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode')->default('in_out');
            $table->time('absent_cutoff_time')->nullable();
            $table->time('late_after_time')->nullable();
            $table->boolean('allow_multiple_pairs')->default(true);
            $table->unsignedSmallInteger('debounce_seconds')->default(30);
            $table->string('pickup_verification')->default('off');
            $table->unsignedSmallInteger('offline_max_skew_minutes')->default(1440);
            $table->boolean('require_in_out_for_hourly_fees')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'program_id'], 'attendance_settings_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_settings');
    }
};