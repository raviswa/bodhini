<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_whatsapp_channels', static function (Blueprint $table): void {
            $table->string('webhook_secret_id', 64)->nullable()->after('webhook_secret_secondary_version');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_whatsapp_channels', static function (Blueprint $table): void {
            $table->dropColumn('webhook_secret_id');
        });
    }
};
