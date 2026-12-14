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
        Schema::create('scanner_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('device_uuid', 80);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('api_token_hash', 64)->unique();
            $table->string('status', 20)->default('active');
            $table->timestamp('last_seen_at')->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('default_program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('platform', 20)->nullable();
            $table->string('app_version', 40)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'device_uuid'], 'scanner_devices_school_uuid_unique');
            $table->index(['school_id', 'status'], 'scanner_devices_school_status_idx');
            $table->index(['user_id', 'status'], 'scanner_devices_user_status_idx');
        });

        Schema::create('offline_scan_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scanner_device_id')->constrained()->cascadeOnDelete();
            $table->timestamp('uploaded_at');
            $table->unsignedInteger('event_count')->default(0);
            $table->string('status', 20)->default('applied');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['scanner_device_id', 'uploaded_at'], 'offline_scan_batches_device_uploaded_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offline_scan_batches');
        Schema::dropIfExists('scanner_devices');
    }
};
