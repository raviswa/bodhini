<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('autom8_webhook_events', static function (Blueprint $table): void {
            $table->dropUnique(['autom8_event_id']);
            $table->unique(
                ['tenant_whatsapp_channel_id', 'autom8_event_id'],
                'autom8_webhook_channel_event_id_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('autom8_webhook_events', static function (Blueprint $table): void {
            $table->dropUnique('autom8_webhook_channel_event_id_unique');
            $table->unique('autom8_event_id');
        });
    }
};
