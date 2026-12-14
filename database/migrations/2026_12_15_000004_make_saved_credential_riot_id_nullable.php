<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_credentials', function (Blueprint $table) {
            $table->string('riot_id', 41)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('saved_credentials')->whereNull('riot_id')->update(['riot_id' => '']);

        Schema::table('saved_credentials', function (Blueprint $table) {
            $table->string('riot_id', 41)->nullable(false)->change();
        });
    }
};
