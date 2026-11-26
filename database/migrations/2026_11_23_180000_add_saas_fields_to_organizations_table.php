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
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('slug')->nullable()->after('code');
            $table->json('app_branding')->nullable()->after('phone');
            $table->string('plan_code')->nullable()->after('trial_ends_at');
            $table->unsignedInteger('max_campuses')->nullable()->after('plan_code');
            $table->unsignedInteger('max_children')->nullable()->after('max_campuses');
            $table->string('timezone')->default('Asia/Kolkata')->after('max_children');
            $table->string('gstin')->nullable()->after('timezone');
        });

        $used = [];

        foreach (DB::table('organizations')->orderBy('id')->cursor() as $organization) {
            $base = Str::slug((string) $organization->code) ?: Str::slug((string) $organization->name) ?: 'org-'.$organization->id;
            $slug = $base;
            $suffix = 2;

            while (isset($used[$slug])) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $used[$slug] = true;

            DB::table('organizations')->where('id', $organization->id)->update([
                'slug' => $slug,
                'app_branding' => json_encode([
                    'display_name' => $organization->name,
                    'logo_path' => null,
                    'primary_color' => null,
                    'secondary_color' => null,
                    'store_build' => false,
                ]),
            ]);
        }

        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('slug')->nullable(false)->change();
            $table->unique('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'app_branding',
                'plan_code',
                'max_campuses',
                'max_children',
                'timezone',
                'gstin',
            ]);
        });
    }
};
