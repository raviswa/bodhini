<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('official_document_signatories', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('designation', 100);
            $table->longText('image');
            $table->timestamps();
        });

        Schema::create('official_document_seals', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->longText('image');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_document_seals');
        Schema::dropIfExists('official_document_signatories');
    }
};
