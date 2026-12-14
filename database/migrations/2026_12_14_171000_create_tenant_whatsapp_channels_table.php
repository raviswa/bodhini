<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_whatsapp_channels', static function (Blueprint $table): void {
            $table->id();
            $table->uuid('webhook_channel_uuid')->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->string('campus_key', 26);
            $table->string('autom8_workspace_id', 26)->nullable();
            $table->string('autom8_channel_id', 26)->nullable();
            $table->text('api_key')->nullable();
            $table->string('api_key_prefix', 32)->nullable();
            $table->text('webhook_secret_primary')->nullable();
            $table->text('webhook_secret_secondary')->nullable();
            $table->unsignedSmallInteger('webhook_secret_primary_version')->default(1);
            $table->unsignedSmallInteger('webhook_secret_secondary_version')->nullable();
            $table->string('waba_id', 64)->nullable();
            $table->string('phone_number_id', 64)->nullable();
            $table->string('display_phone_number', 32)->nullable();
            $table->text('meta_pin')->nullable();
            $table->string('status', 32)->default('disconnected');
            $table->string('quality_rating', 32)->nullable();
            $table->string('messaging_limit_tier', 64)->nullable();
            $table->json('messaging_limit_snapshot')->nullable();
            $table->json('template_statuses')->nullable();
            $table->json('enabled_workflows')->nullable();
            $table->boolean('marketing_module_enabled')->default(false);
            $table->boolean('marketing_broadcasts_enabled')->default(false);
            $table->boolean('utility_templates_enabled')->default(false);
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();
            $table->timestamp('last_usage_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'campus_key']);
            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_whatsapp_channels');
    }
};
