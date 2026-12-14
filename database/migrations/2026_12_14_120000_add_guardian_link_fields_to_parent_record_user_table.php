<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_record_user', static function (Blueprint $table): void {
            $table->string('relationship')->nullable()->after('user_id');
            $table->boolean('is_fee_payer')->default(false)->after('relationship');
            $table->timestamp('consent_photo_on_id_at')->nullable()->after('is_fee_payer');
            $table->foreignId('consent_photo_on_id_by')->nullable()->after('consent_photo_on_id_at')->constrained('users')->nullOnDelete();
            $table->timestamp('consent_health_share_at')->nullable()->after('consent_photo_on_id_by');
            $table->foreignId('consent_health_share_by')->nullable()->after('consent_health_share_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('parent_record_user', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('consent_health_share_by');
            $table->dropColumn('consent_health_share_at');
            $table->dropConstrainedForeignId('consent_photo_on_id_by');
            $table->dropColumn('consent_photo_on_id_at');
            $table->dropColumn('is_fee_payer');
            $table->dropColumn('relationship');
        });
    }
};