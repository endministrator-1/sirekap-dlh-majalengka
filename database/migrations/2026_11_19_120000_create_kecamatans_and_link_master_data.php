<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kecamatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        $withForeignKeys = DB::getDriverName() !== 'sqlite';

        Schema::table('pelanggans', function (Blueprint $table) use ($withForeignKeys) {
            $table->unsignedBigInteger('kecamatan_id')->nullable()->after('id');
            $table->unique(['kecamatan_id', 'nama_wajib_pajak']);

            if ($withForeignKeys) {
                $table->foreign('kecamatan_id')->references('id')->on('kecamatans')->nullOnDelete();
            }
        });

        Schema::table('retribusis', function (Blueprint $table) use ($withForeignKeys) {
            $table->unsignedBigInteger('kecamatan_id')->nullable()->after('id');
            $table->unsignedBigInteger('pelanggan_id')->nullable()->after('kecamatan_id');

            if ($withForeignKeys) {
                $table->foreign('kecamatan_id')->references('id')->on('kecamatans')->nullOnDelete();
                $table->foreign('pelanggan_id')->references('id')->on('pelanggans')->nullOnDelete();
            }
        });

        // Backfill dari data master yang sudah ada, tanpa membuat duplikat.
        $now = now();

        foreach (DB::table('pelanggans')->orderBy('id')->pluck('daerah_kecamatan')->unique()->values() as $nama) {
            $kecamatanId = DB::table('kecamatans')->insertGetId([
                'nama' => $nama,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('pelanggans')
                ->where('daerah_kecamatan', $nama)
                ->update(['kecamatan_id' => $kecamatanId]);
        }

        foreach (DB::table('pelanggans')->get(['id', 'kecamatan_id', 'daerah_kecamatan', 'nama_wajib_pajak']) as $pelanggan) {
            DB::table('retribusis')
                ->where('daerah_kecamatan', $pelanggan->daerah_kecamatan)
                ->where('nama_wajib_pajak', $pelanggan->nama_wajib_pajak)
                ->update([
                    'kecamatan_id' => $pelanggan->kecamatan_id,
                    'pelanggan_id' => $pelanggan->id,
                ]);
        }
    }

    public function down(): void
    {
        $withForeignKeys = DB::getDriverName() !== 'sqlite';

        Schema::table('retribusis', function (Blueprint $table) use ($withForeignKeys) {
            if ($withForeignKeys) {
                $table->dropForeign(['pelanggan_id']);
                $table->dropForeign(['kecamatan_id']);
            }
            $table->dropColumn(['pelanggan_id', 'kecamatan_id']);
        });

        Schema::table('pelanggans', function (Blueprint $table) use ($withForeignKeys) {
            $table->dropUnique(['kecamatan_id', 'nama_wajib_pajak']);
            if ($withForeignKeys) {
                $table->dropForeign(['kecamatan_id']);
            }
            $table->dropColumn('kecamatan_id');
        });

        Schema::dropIfExists('kecamatans');
    }
};
