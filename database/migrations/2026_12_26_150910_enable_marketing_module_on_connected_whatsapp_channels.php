<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenant_whatsapp_channels')
            ->whereIn('status', ['connected', 'degraded'])
            ->update(['marketing_module_enabled' => true]);
    }

    public function down(): void
    {
        DB::table('tenant_whatsapp_channels')
            ->whereIn('status', ['connected', 'degraded'])
            ->update(['marketing_module_enabled' => false]);
    }
};
