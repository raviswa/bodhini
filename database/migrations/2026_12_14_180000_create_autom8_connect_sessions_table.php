<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autom8_connect_sessions', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tenant_whatsapp_channel_id')->constrained()->cascadeOnDelete();
            $table->string('campus_key', 26);
            $table->string('state', 128)->unique();
            $table->foreignId('admin_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('autom8_connect_session_id', 26)->nullable();
            $table->text('connect_url')->nullable();
            $table->timestamp('expires_at');
            $table->string('callback_workspace_id', 26)->nullable();
            $table->string('callback_channel_id', 26)->nullable();
            $table->timestamp('callback_received_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'admin_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autom8_connect_sessions');
    }
};
