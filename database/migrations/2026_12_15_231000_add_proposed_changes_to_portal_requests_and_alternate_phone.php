<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal_requests', static function (Blueprint $table): void {
            $table->json('proposed_changes')->nullable()->after('message');
        });

        Schema::table('users', static function (Blueprint $table): void {
            $table->string('alternate_phone', 30)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('portal_requests', static function (Blueprint $table): void {
            $table->dropColumn('proposed_changes');
        });

        Schema::table('users', static function (Blueprint $table): void {
            $table->dropColumn('alternate_phone');
        });
    }
};
