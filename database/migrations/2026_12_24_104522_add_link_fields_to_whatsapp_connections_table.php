<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_connections', static function (Blueprint $table): void {
            $table->string('path', 32)->nullable()->change();
            $table->string('autom8_tenant_id', 64)->nullable()->after('whatsapp_account_id');
            $table->boolean('guardian_overlay_enabled')->default(false)->after('autom8_tenant_id');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_connections', static function (Blueprint $table): void {
            $table->dropColumn(['autom8_tenant_id', 'guardian_overlay_enabled']);
            $table->string('path', 8)->nullable()->change();
        });
    }
};
