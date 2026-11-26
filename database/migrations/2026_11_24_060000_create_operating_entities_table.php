<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('operating_entities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->string('gstin')->nullable();
            $table->string('timezone')->default('Asia/Kolkata');
            $table->string('subscription_payer')->default('brand');
            $table->string('status')->default('active');
            $table->json('bank_meta')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'status']);
        });

        Schema::table('schools', function (Blueprint $table): void {
            $table->foreignId('operating_entity_id')
                ->nullable()
                ->after('organization_id')
                ->constrained('operating_entities')
                ->nullOnDelete();
        });

        foreach (DB::table('organizations')->orderBy('id')->cursor() as $organization) {
            $code = 'OE-'.Str::upper(Str::substr((string) $organization->code, 0, 8));
            $entityId = DB::table('operating_entities')->insertGetId([
                'organization_id' => $organization->id,
                'name' => $organization->name,
                'code' => $code,
                'gstin' => $organization->gstin ?? null,
                'timezone' => $organization->timezone ?? 'Asia/Kolkata',
                'subscription_payer' => 'brand',
                'status' => 'active',
                'bank_meta' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('schools')
                ->where('organization_id', $organization->id)
                ->whereNull('operating_entity_id')
                ->update(['operating_entity_id' => $entityId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('operating_entity_id');
        });

        Schema::dropIfExists('operating_entities');
    }
};
