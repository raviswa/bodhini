<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_guardian_leave_requests', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->string('guardian_phone', 32);
            $table->date('leave_date');
            $table->text('note')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('external_event_id', 26)->unique();
            $table->timestamps();

            $table->index(['school_id', 'status', 'leave_date'], 'guardian_leave_school_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardian_leave_requests');
    }
};