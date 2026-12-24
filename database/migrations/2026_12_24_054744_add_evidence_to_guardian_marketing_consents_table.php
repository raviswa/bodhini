<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guardian_marketing_consents', static function (Blueprint $table): void {
            $table->string('form_id', 64)->nullable()->after('source');
            $table->string('captured_by', 120)->nullable()->after('form_id');
            $table->timestamp('captured_at')->nullable()->after('captured_by');
            $table->string('last_delivery_status', 32)->nullable()->after('captured_at');
            $table->timestamp('last_delivery_at')->nullable()->after('last_delivery_status');
        });
    }

    public function down(): void
    {
        Schema::table('guardian_marketing_consents', static function (Blueprint $table): void {
            $table->dropColumn([
                'form_id',
                'captured_by',
                'captured_at',
                'last_delivery_status',
                'last_delivery_at',
            ]);
        });
    }
};
