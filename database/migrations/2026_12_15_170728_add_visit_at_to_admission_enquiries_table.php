<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_enquiries', static function (Blueprint $table): void {
            $table->timestamp('visit_at')->nullable()->after('follow_up_at');
        });
    }

    public function down(): void
    {
        Schema::table('admission_enquiries', static function (Blueprint $table): void {
            $table->dropColumn('visit_at');
        });
    }
};
