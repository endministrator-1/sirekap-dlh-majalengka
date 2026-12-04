<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $namaWajibPajakTerdaftar = [
            'TPA Heuleut',
            'Terminal Kadipaten',
            'Pasar Cigasong',
            'Pasar Kadipaten',
            'Pasar Prapatan',
            'Pasar Talaga',
            'Terminal Cikijing',
            'Terminal Rajagaluh',
            'Kubang',
            'Pasar Cikijing',
            'Pertokoan Kadipaten',
            'Perusahaan Kadipaten',
            'Penginapan Family',
            'Warteg Kharisma',
            'Rocket Chicken',
            'Hotel Pelangi',
            'Minimarket Kadipaten',
            '17 Swalayan Kadipaten',
            'Hotel Arya',
            'Kaki Lima',
            'Permukiman Kadipaten',
            'Pusat Gadai',
            'RM Djaja',
            'RM Mega Minang',
        ];

        DB::transaction(function () use ($namaWajibPajakTerdaftar) {
            $pelangganKedaluwarsa = DB::table('pelanggans')
                ->whereNotIn('nama_wajib_pajak', $namaWajibPajakTerdaftar)
                ->pluck('id');

            DB::table('retribusis')
                ->whereIn('pelanggan_id', $pelangganKedaluwarsa)
                ->update(['pelanggan_id' => null]);

            DB::table('pelanggans')
                ->whereIn('id', $pelangganKedaluwarsa)
                ->delete();
        });
    }

    public function down(): void
    {
        // Removed customer records cannot be reconstructed from the remaining data.
    }
};
