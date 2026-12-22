<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_receipt_print_settings', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('document_title', 120)->default('Fee receipt');
            $table->string('header_subtitle', 200)->nullable();
            $table->text('footer_text')->nullable();
            $table->string('accent_color', 7)->nullable();
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_campus_address')->default(true);
            $table->boolean('show_payment_reference')->default(true);
            $table->boolean('show_gst_breakdown')->default(true);
            $table->string('signature_label', 120)->nullable();
            $table->timestamps();

            $table->index('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_receipt_print_settings');
    }
};
