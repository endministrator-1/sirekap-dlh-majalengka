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
            $table->string('jenis_retribusi')->nullable()->after('jenis_pajak');
        });

        DB::table('retribusis')
            ->where('periode', 'Harian')
            ->update(['jenis_retribusi' => 'Harian']);

        DB::table('retribusis')
            ->whereNull('jenis_retribusi')
            ->update(['jenis_retribusi' => 'Bulanan']);
    }

    public function down(): void
    {
        Schema::table('retribusis', function (Blueprint $table) {
            $table->dropColumn('jenis_retribusi');
        });
    }
};
