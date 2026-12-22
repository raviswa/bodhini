<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_guardian_leave_requests', static function (Blueprint $table): void {
            $table->date('leave_until')->nullable()->after('leave_date');
            $table->foreignId('assigned_teacher_id')->nullable()->after('student_record_id')->constrained('users')->nullOnDelete();
            $table->date('register_applied_through')->nullable()->after('status');
        });

        DB::table('student_guardian_leave_requests')
            ->whereNull('leave_until')
            ->update(['leave_until' => DB::raw('leave_date')]);

        Schema::table('student_guardian_leave_requests', static function (Blueprint $table): void {
            $table->date('leave_until')->nullable(false)->change();
            $table->index(['assigned_teacher_id', 'status'], 'guardian_leave_teacher_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('student_guardian_leave_requests', static function (Blueprint $table): void {
            $table->dropIndex('guardian_leave_teacher_status_idx');
            $table->dropConstrainedForeignId('assigned_teacher_id');
            $table->dropColumn(['leave_until', 'register_applied_through']);
        });
    }
};
