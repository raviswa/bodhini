<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->text('parent_note')->nullable()->after('description');
            $table->timestamp('parent_note_reviewed_at')->nullable()->after('parent_note');
            $table->foreignId('parent_note_reviewed_by')->nullable()->after('parent_note_reviewed_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_note_reviewed_by');
            $table->dropColumn(['parent_note', 'parent_note_reviewed_at']);
        });
    }
};
