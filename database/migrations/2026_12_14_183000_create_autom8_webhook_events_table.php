<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autom8_webhook_events', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_whatsapp_channel_id')->constrained()->cascadeOnDelete();
            $table->string('autom8_event_id', 26)->unique();
            $table->string('event_type', 64);
            $table->json('payload');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();

            $table->index(['tenant_whatsapp_channel_id', 'event_type'], 'autom8_webhook_channel_event_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autom8_webhook_events');
    }
};