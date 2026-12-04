<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retribusis', function (Blueprint $table) {
            $table->string('periode_sampai')->nullable()->after('periode');
        });
    }

    public function down(): void
    {
        Schema::table('retribusis', function (Blueprint $table) {
            $table->dropColumn('periode_sampai');
        });
    }
};
