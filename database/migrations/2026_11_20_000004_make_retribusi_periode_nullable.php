<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retribusis', function (Blueprint $table) {
            $table->string('periode')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('retribusis')
            ->whereNull('periode')
            ->update(['periode' => '']);

        Schema::table('retribusis', function (Blueprint $table) {
            $table->string('periode')->nullable(false)->change();
        });
    }
};
