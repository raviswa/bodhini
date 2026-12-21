<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Phone numbers are unique. An empty string is one value, so only one
     * account can hold it. A blank phone is stored as null.
     */
    public function up(): void
    {
        DB::table('users')->where('phone', '')->update(['phone' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
