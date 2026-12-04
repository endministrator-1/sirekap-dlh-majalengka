<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retribusi extends Model
{
    use HasFactory;

    protected $fillable = [
        'pelanggan_id',
        'tanggal_transaksi',
        'nama_wajib_pajak',
        'jenis_pajak',
        'jenis_retribusi',
        'alamat_lokasi',
        'periode',
        'periode_sampai',
        'setoran_key',
        'nominal',
        'bukti_nota',
    ];

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public static function buildSetoranKey(?string $periode, ?string $periodeSampai): string
    {
        return hash('sha256', ($periode ?? '')."\0".($periodeSampai ?? $periode ?? ''));
    }

    public function getPeriodeTagihanLabelAttribute(): string
    {
        if ($this->jenis_retribusi === 'Bulanan' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $this->periode)) {
            $awal = Carbon::createFromFormat('!Y-m', $this->periode)
                ->locale('id')
                ->translatedFormat('F Y');

            if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $this->periode_sampai)) {
                $akhir = Carbon::createFromFormat('!Y-m', $this->periode_sampai)
                    ->locale('id')
                    ->translatedFormat('F Y');

                return $awal === $akhir ? $awal : $awal.' – '.$akhir;
            }

            return $awal;
        }

        if ($this->jenis_retribusi === 'Harian' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->periode)) {
            $awal = Carbon::parse($this->periode)->format('d/m/Y');

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->periode_sampai)) {
                $akhir = Carbon::parse($this->periode_sampai)->format('d/m/Y');

                return $awal === $akhir ? $awal : $awal.' – '.$akhir;
            }

            return $awal;
        }

        return 'Belum ditentukan';
    }
}
