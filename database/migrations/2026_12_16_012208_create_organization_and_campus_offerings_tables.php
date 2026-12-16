<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_offerings', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('offering', 32);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'offering']);
        });

        Schema::create('campus_offering_overrides', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('offering', 32);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'offering']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_offering_overrides');
        Schema::dropIfExists('organization_offerings');
    }
};
