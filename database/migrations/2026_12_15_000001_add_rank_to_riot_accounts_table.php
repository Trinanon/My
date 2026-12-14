<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riot_accounts', function (Blueprint $table) {
            $table->string('rank', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('riot_accounts', function (Blueprint $table) {
            $table->dropColumn('rank');
        });
    }
};
