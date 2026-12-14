<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Map legacy Skuul programme kinds onto preschool | daycare | enrichment | tuition.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('programs')->where('type', 'core')->update(['type' => 'preschool']);

        DB::table('programs')
            ->whereIn('type', ['club', 'intervention', 'support_service', 'extracurricular', 'special'])
            ->update(['type' => 'enrichment']);
    }

    public function down(): void
    {
        DB::table('programs')->where('type', 'preschool')->update(['type' => 'core']);
        DB::table('programs')->where('type', 'enrichment')->update(['type' => 'club']);
        DB::table('programs')->where('type', 'daycare')->update(['type' => 'core']);
        DB::table('programs')->where('type', 'tuition')->update(['type' => 'club']);
    }
};
