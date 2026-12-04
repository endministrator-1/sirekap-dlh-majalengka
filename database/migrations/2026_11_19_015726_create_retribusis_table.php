<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retribusis', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_transaksi');
            $table->string('daerah_kecamatan');
            $table->string('nama_wajib_pajak');
            $table->string('jenis_pajak')->default('-');
            $table->string('alamat_lokasi')->default('-');
            $table->string('periode');
            $table->bigInteger('nominal');
            $table->string('bukti_nota');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retribusis');
    }
};
