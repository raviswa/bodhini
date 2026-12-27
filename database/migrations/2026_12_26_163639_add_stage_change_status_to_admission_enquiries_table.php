<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_enquiries', static function (Blueprint $table): void {
            $table->string('stage_change_status', 16)->nullable()->after('partner_state_sequence');
            $table->string('stage_change_requested_stage', 32)->nullable()->after('stage_change_status');
            $table->string('stage_change_request_id', 36)->nullable()->after('stage_change_requested_stage');
            $table->string('stage_change_error', 255)->nullable()->after('stage_change_request_id');
            $table->timestamp('stage_change_expires_at')->nullable()->after('stage_change_error');
        });
    }

    public function down(): void
    {
        Schema::table('admission_enquiries', static function (Blueprint $table): void {
            $table->dropColumn([
                'stage_change_status',
                'stage_change_requested_stage',
                'stage_change_request_id',
                'stage_change_error',
                'stage_change_expires_at',
            ]);
        });
    }
};
