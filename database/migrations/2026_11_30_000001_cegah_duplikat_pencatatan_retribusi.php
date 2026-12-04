<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retribusis', function (Blueprint $table) {
            $table->unique(
                ['nama_wajib_pajak', 'tanggal_transaksi', 'jenis_retribusi'],
                'retribusis_setoran_unik'
            );
        });
    }

    public function down(): void
    {
        Schema::table('retribusis', function (Blueprint $table) {
            $table->dropUnique('retribusis_setoran_unik');
        });
    }
};
