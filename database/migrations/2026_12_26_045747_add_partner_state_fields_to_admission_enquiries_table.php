<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_enquiries', static function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable()->unique()->after('id');
            $table->unsignedBigInteger('partner_state_sequence')->default(0)->after('status');
        });

        DB::table('admission_enquiries')->orderBy('id')->lazyById()->each(function (object $row): void {
            if ($row->public_id !== null) {
                return;
            }

            DB::table('admission_enquiries')->where('id', $row->id)->update([
                'public_id' => (string) Str::ulid(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('admission_enquiries', static function (Blueprint $table): void {
            $table->dropUnique(['public_id']);
            $table->dropColumn(['public_id', 'partner_state_sequence']);
        });
    }
};
