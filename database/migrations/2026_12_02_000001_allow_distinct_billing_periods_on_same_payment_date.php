<?php

use App\Models\Retribusi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE_INDEX = 'retribusis_setoran_unik';
    private const PERIOD_UNIQUE_INDEX = 'retribusis_setoran_periode_unik';

    public function up(): void
    {
        Schema::table('retribusis', function (Blueprint $table) {
            $table->char('setoran_key', 64)->nullable()->after('periode_sampai');
        });

        DB::table('retribusis')
            ->select(['id', 'periode', 'periode_sampai'])
            ->orderBy('id')
            ->chunkById(500, function ($retribusis): void {
                foreach ($retribusis as $retribusi) {
                    DB::table('retribusis')
                        ->where('id', $retribusi->id)
                        ->update([
                            'setoran_key' => Retribusi::buildSetoranKey(
                                $retribusi->periode,
                                $retribusi->periode_sampai
                            ),
                        ]);
                }
            });

        Schema::table('retribusis', function (Blueprint $table) {
            $table->dropUnique(self::UNIQUE_INDEX);
            $table->unique(
                ['nama_wajib_pajak', 'tanggal_transaksi', 'jenis_retribusi', 'setoran_key'],
                self::PERIOD_UNIQUE_INDEX
            );
        });
    }

    public function down(): void
    {
        $duplicateExists = DB::table('retribusis')
            ->select('nama_wajib_pajak', 'tanggal_transaksi', 'jenis_retribusi')
            ->groupBy('nama_wajib_pajak', 'tanggal_transaksi', 'jenis_retribusi')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateExists) {
            throw new \LogicException(
                'Cannot restore the payment-date-only unique index while multiple billing periods exist for the same taxpayer, payment date, and retribution type.'
            );
        }

        Schema::table('retribusis', function (Blueprint $table) {
            $table->dropUnique(self::PERIOD_UNIQUE_INDEX);
            $table->unique(
                ['nama_wajib_pajak', 'tanggal_transaksi', 'jenis_retribusi'],
                self::UNIQUE_INDEX
            );
            $table->dropColumn('setoran_key');
        });
    }
};
