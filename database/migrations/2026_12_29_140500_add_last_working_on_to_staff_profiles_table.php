<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The last working day an experience certificate states.
     *
     * It is kept apart from left_on, which ends the person's access to the campus.
     */
    public function up(): void
    {
        Schema::table('staff_profiles', static function (Blueprint $table): void {
            $table->date('last_working_on')->nullable()->after('left_on');
        });
    }

    public function down(): void
    {
        Schema::table('staff_profiles', static function (Blueprint $table): void {
            $table->dropColumn('last_working_on');
        });
    }
};
