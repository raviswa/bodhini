<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_lookup_audit_logs', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_whatsapp_channel_id')->constrained()->cascadeOnDelete();
            $table->string('correlation_id', 26);
            $table->string('route', 128);
            $table->string('phone_hash', 64)->nullable();
            $table->string('child_public_id', 26)->nullable();
            $table->string('verification_level', 16)->nullable();
            $table->timestamp('logged_at');
            $table->timestamps();

            $table->index(['organization_id', 'logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_lookup_audit_logs');
    }
};