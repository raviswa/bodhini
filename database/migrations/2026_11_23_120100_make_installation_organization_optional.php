<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A platform install records the owner without creating a customer organization.
     */
    public function up(): void
    {
        Schema::table('installations', function (Blueprint $table): void {
            $table->foreignId('organization_id')->nullable()->change();
            $table->foreignId('school_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installations', function (Blueprint $table): void {
            $table->foreignId('organization_id')->nullable(false)->change();
            $table->foreignId('school_id')->nullable(false)->change();
        });
    }
};
