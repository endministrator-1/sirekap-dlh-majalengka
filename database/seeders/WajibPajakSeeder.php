<?php

namespace Database\Seeders;

use App\Models\Pelanggan;
use App\Support\WajibPajakRoster;
use Illuminate\Database\Seeder;

class WajibPajakSeeder extends Seeder
{
    public function run(): void
    {
        foreach (WajibPajakRoster::all() as $index => $item) {
            $pelanggan = Pelanggan::firstOrNew(['nama_wajib_pajak' => $item['nama']]);
            if (! $pelanggan->exists) {
                $pelanggan->kategori = 'Rumah Tangga';
                $pelanggan->tarif_default = 5000;
            }
            $pelanggan->urutan = $index + 1;
            $pelanggan->jenis_retribusi = $item['jenis'];
            $pelanggan->save();
        }
    }
}
