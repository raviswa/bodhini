<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_connections', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('state', 64)->default('not_started');
            $table->string('reason', 64)->nullable();
            $table->string('next_step', 500)->nullable();
            $table->string('path', 8)->nullable();
            $table->string('ownership_model', 32)->default('company_owned');
            $table->string('meta_portfolio_id', 64)->nullable();
            $table->string('messaging_account_id', 64)->nullable();
            $table->string('whatsapp_account_id', 64)->nullable();
            $table->json('phone_numbers')->nullable();
            $table->json('checklist')->nullable();
            $table->json('template_counts')->nullable();
            $table->string('quality_rating', 32)->nullable();
            $table->string('messaging_limit_tier', 64)->nullable();
            $table->boolean('business_verification_complete')->default(false);
            $table->boolean('previous_provider_still_routing')->default(false);
            $table->boolean('test_send_succeeded')->default(false);
            $table->boolean('webhook_received')->default(false);
            $table->timestamp('mirrored_at')->nullable();
            $table->timestamps();

            $table->unique('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_connections');
    }
};
