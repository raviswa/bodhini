<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autom8_channel_usage_snapshots', static function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_whatsapp_channel_id');
            $table->foreign('tenant_whatsapp_channel_id', 'autom8_usage_snap_channel_fk')
                ->references('id')
                ->on('tenant_whatsapp_channels')
                ->cascadeOnDelete();
            $table->date('period_from');
            $table->date('period_to');
            $table->json('usage_payload');
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(
                ['tenant_whatsapp_channel_id', 'period_from', 'period_to'],
                'autom8_usage_channel_period_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autom8_channel_usage_snapshots');
    }
};