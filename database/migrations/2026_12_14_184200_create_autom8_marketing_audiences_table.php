<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autom8_marketing_audiences', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_whatsapp_channel_id')->constrained()->cascadeOnDelete();
            $table->string('campus_key', 26);
            $table->string('name', 128);
            $table->string('audience_ulid', 26)->unique();
            $table->unsignedInteger('last_contact_count')->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_whatsapp_channel_id', 'name'], 'autom8_mkt_aud_channel_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autom8_marketing_audiences');
    }
};