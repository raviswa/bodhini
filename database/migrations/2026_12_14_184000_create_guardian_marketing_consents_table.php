<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_marketing_consents', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone_e164', 32);
            $table->timestamp('opted_in_at')->nullable();
            $table->timestamp('opted_out_at')->nullable();
            $table->string('source', 64)->nullable();
            $table->string('wording_version', 32)->nullable();
            $table->string('consent_ref', 26)->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'phone_e164'], 'guardian_mkt_consent_org_phone_unique');
            $table->index(['organization_id', 'opted_out_at'], 'guardian_mkt_consent_org_opt_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_marketing_consents');
    }
};