<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_launch_audits', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_whatsapp_channel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('audience_ulid', 26);
            $table->unsignedInteger('audience_size')->default(0);
            $table->string('broadcast_ulid', 26)->nullable();
            $table->timestamp('launched_at');
            $table->timestamps();

            $table->index(['organization_id', 'launched_at'], 'mkt_launch_org_launched_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_launch_audits');
    }
};