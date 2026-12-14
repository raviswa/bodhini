<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_template_bindings', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_whatsapp_channel_id')->constrained()->cascadeOnDelete();
            $table->string('system_slug', 64);
            $table->string('language', 8);
            $table->string('template_name', 128)->nullable();
            $table->string('status', 32)->default('approved');
            $table->string('category', 32)->default('utility');
            $table->unsignedSmallInteger('variables_schema_version')->default(1);
            $table->timestamps();

            $table->unique(['tenant_whatsapp_channel_id', 'system_slug', 'language'], 'whatsapp_template_bindings_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_template_bindings');
    }
};
