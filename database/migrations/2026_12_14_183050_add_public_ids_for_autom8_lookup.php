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
        Schema::table('student_records', static function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable()->unique()->after('id');
        });

        if (Schema::hasTable('student_fee_receipts')) {
            Schema::table('student_fee_receipts', static function (Blueprint $table): void {
                $table->char('public_id', 26)->nullable()->unique()->after('id');
            });
        }

        DB::table('student_records')->orderBy('id')->lazyById()->each(function (object $row): void {
            if ($row->public_id !== null) {
                return;
            }

            DB::table('student_records')->where('id', $row->id)->update([
                'public_id' => (string) Str::ulid(),
            ]);
        });

        if (Schema::hasTable('student_fee_receipts')) {
            DB::table('student_fee_receipts')->orderBy('id')->lazyById()->each(function (object $row): void {
                if ($row->public_id !== null) {
                    return;
                }

                DB::table('student_fee_receipts')->where('id', $row->id)->update([
                    'public_id' => (string) Str::ulid(),
                ]);
            });
        }

        Schema::table('student_records', static function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable(false)->change();
        });

        if (Schema::hasTable('student_fee_receipts')) {
            Schema::table('student_fee_receipts', static function (Blueprint $table): void {
                $table->char('public_id', 26)->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_fee_receipts')) {
            Schema::table('student_fee_receipts', static function (Blueprint $table): void {
                $table->dropColumn('public_id');
            });
        }

        Schema::table('student_records', static function (Blueprint $table): void {
            $table->dropColumn('public_id');
        });
    }
};