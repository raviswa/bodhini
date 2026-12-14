<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', static function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable()->unique()->after('id');
        });

        Schema::table('schools', static function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable()->unique()->after('id');
        });

        DB::table('organizations')->orderBy('id')->lazyById()->each(function (object $row): void {
            if ($row->public_id !== null) {
                return;
            }

            DB::table('organizations')->where('id', $row->id)->update([
                'public_id' => (string) Str::ulid(),
            ]);
        });

        DB::table('schools')->orderBy('id')->lazyById()->each(function (object $row): void {
            if ($row->public_id !== null) {
                return;
            }

            DB::table('schools')->where('id', $row->id)->update([
                'public_id' => (string) Str::ulid(),
            ]);
        });

        Schema::table('organizations', static function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable(false)->change();
        });

        Schema::table('schools', static function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('schools', static function (Blueprint $table): void {
            $table->dropColumn('public_id');
        });

        Schema::table('organizations', static function (Blueprint $table): void {
            $table->dropColumn('public_id');
        });
    }
};
