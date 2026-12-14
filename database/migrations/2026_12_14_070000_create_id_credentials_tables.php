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
        Schema::create('id_credentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->string('token_hash', 64)->unique();
            $table->string('status', 30)->default('active');
            $table->string('card_number', 40);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('replaced_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('id_credentials')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deactivated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('replacement_reason')->nullable();
            $table->string('photo_snapshot_path')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'card_number'], 'id_credentials_school_card_unique');
            $table->index(['school_id', 'subject_type', 'subject_id'], 'id_credentials_school_subject_idx');
            $table->index(['school_id', 'status'], 'id_credentials_school_status_idx');
        });

        Schema::create('id_credential_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('credential_id')->constrained('id_credentials')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('action', 40);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_credential_events');
        Schema::dropIfExists('id_credentials');
    }
};
