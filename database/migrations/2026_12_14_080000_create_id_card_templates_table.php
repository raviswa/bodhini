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
        Schema::create('id_card_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('design_key', 40);
            $table->string('orientation', 20);
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->json('colours')->nullable();
            $table->boolean('show_blood_group')->default(false);
            $table->boolean('show_admission_number')->default(true);
            $table->boolean('show_role_or_programme')->default(true);
            $table->string('back_phone')->nullable();
            $table->text('back_text')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'name'], 'id_card_templates_school_name_unique');
            $table->index(['school_id', 'is_default'], 'id_card_templates_school_default_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_card_templates');
    }
};
