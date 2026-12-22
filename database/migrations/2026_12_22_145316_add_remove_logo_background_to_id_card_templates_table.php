<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('id_card_templates', static function (Blueprint $table): void {
            $table->boolean('remove_logo_background')->default(false)->after('show_logo');
        });
    }

    public function down(): void
    {
        Schema::table('id_card_templates', static function (Blueprint $table): void {
            $table->dropColumn('remove_logo_background');
        });
    }
};
