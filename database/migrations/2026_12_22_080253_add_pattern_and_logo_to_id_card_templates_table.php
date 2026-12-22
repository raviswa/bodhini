<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('id_card_templates', static function (Blueprint $table): void {
            $table->string('pattern', 20)->default('corners')->after('colours');
            $table->boolean('show_logo')->default(true)->after('pattern');
            $table->boolean('show_guardian_details')->default(true)->after('show_role_or_programme');
            $table->boolean('show_academic_year')->default(true)->after('show_guardian_details');
        });
    }

    public function down(): void
    {
        Schema::table('id_card_templates', static function (Blueprint $table): void {
            $table->dropColumn(['pattern', 'show_logo', 'show_guardian_details', 'show_academic_year']);
        });
    }
};
