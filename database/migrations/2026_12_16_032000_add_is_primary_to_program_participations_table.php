<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_participations', static function (Blueprint $table): void {
            $table->boolean('is_primary')->default(false)->after('status');
        });

        // Backfill: earliest running (or any) participation per enrollment becomes primary.
        $enrollmentIds = DB::table('program_participations')
            ->distinct()
            ->pluck('student_record_id');

        foreach ($enrollmentIds as $enrollmentId) {
            $primaryId = DB::table('program_participations')
                ->where('student_record_id', $enrollmentId)
                ->whereIn('status', ['requested', 'active'])
                ->orderBy('starts_on')
                ->orderBy('id')
                ->value('id');

            if ($primaryId === null) {
                $primaryId = DB::table('program_participations')
                    ->where('student_record_id', $enrollmentId)
                    ->orderBy('starts_on')
                    ->orderBy('id')
                    ->value('id');
            }

            if ($primaryId !== null) {
                DB::table('program_participations')
                    ->whereKey($primaryId)
                    ->update(['is_primary' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('program_participations', static function (Blueprint $table): void {
            $table->dropColumn('is_primary');
        });
    }
};
