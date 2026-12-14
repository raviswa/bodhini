<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autom8_outbox_events', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_whatsapp_channel_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key', 26);
            $table->string('correlation_id', 26);
            $table->string('event_type', 64);
            $table->json('payload');
            $table->json('resolution_warnings')->nullable();
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->string('autom8_message_id', 26)->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_whatsapp_channel_id', 'idempotency_key'], 'autom8_outbox_channel_idempotency_unique');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autom8_outbox_events');
    }
};
