<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_wajib_pajak',
        'kategori',
        'jenis_retribusi',
        'urutan',
        'tarif_default',
    ];

    public function retribusis(): HasMany
    {
        return $this->hasMany(Retribusi::class);
    }
}
