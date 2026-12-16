<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_handoff_requests', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('guardian_phone', 32);
            $table->foreignId('student_record_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->string('autom8_session_id', 64)->nullable();
            $table->string('external_event_id', 26)->unique();
            $table->string('status', 16)->default('open');
            $table->text('staff_reply')->nullable();
            $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status', 'created_at'], 'whatsapp_handoff_school_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_handoff_requests');
    }
};
