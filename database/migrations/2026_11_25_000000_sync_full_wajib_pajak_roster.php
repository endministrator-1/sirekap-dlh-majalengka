<?php

use App\Support\WajibPajakRoster;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            foreach (WajibPajakRoster::renamedFrom() as $namaLama => $namaBaru) {
                $lama = DB::table('pelanggans')->where('nama_wajib_pajak', $namaLama)->first();
                if (! $lama) {
                    continue;
                }

                $tujuan = DB::table('pelanggans')->where('nama_wajib_pajak', $namaBaru)->first();
                if ($tujuan && $tujuan->id !== $lama->id) {
                    DB::table('retribusis')->where('pelanggan_id', $lama->id)
                        ->update(['pelanggan_id' => $tujuan->id]);
                    DB::table('pelanggans')->where('id', $lama->id)->delete();
                } else {
                    DB::table('pelanggans')->where('id', $lama->id)
                        ->update(['nama_wajib_pajak' => $namaBaru]);
                }

                DB::table('retribusis')->where('nama_wajib_pajak', $namaLama)
                    ->update(['nama_wajib_pajak' => $namaBaru]);
            }

            foreach (WajibPajakRoster::all() as $index => $wajibPajak) {
                $pelanggan = DB::table('pelanggans')
                    ->where('nama_wajib_pajak', $wajibPajak['nama'])
                    ->first();

                $data = [
                    'nama_wajib_pajak' => $wajibPajak['nama'],
                    'jenis_retribusi' => $wajibPajak['jenis'],
                    'urutan' => $index + 1,
                    'updated_at' => now(),
                ];

                if ($pelanggan) {
                    DB::table('pelanggans')->where('id', $pelanggan->id)->update($data);
                    continue;
                }

                DB::table('pelanggans')->insert($data + [
                    'kategori' => 'Rumah Tangga',
                    'tarif_default' => 5000,
                    'created_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Keep roster records and historical name corrections to avoid removing linked transactions.
    }
};
