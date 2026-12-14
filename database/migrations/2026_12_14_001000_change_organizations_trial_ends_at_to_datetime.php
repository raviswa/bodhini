<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * MySQL/MariaDB TIMESTAMP cannot store dates after 2038-01-19.
     */
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dateTime('trial_ends_at')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->timestamp('trial_ends_at')->nullable()->change();
        });
    }
};
