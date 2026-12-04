<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropForeignKeyIfPresent('retribusis', 'kecamatan_id');
        $this->dropForeignKeyIfPresent('pelanggans', 'kecamatan_id');

        $this->dropColumnsIfPresent('retribusis', ['kecamatan_id', 'daerah_kecamatan']);
        $this->dropUniqueIndexIfPresent('pelanggans', ['kecamatan_id', 'nama_wajib_pajak']);
        $this->dropColumnsIfPresent('pelanggans', ['kecamatan_id', 'daerah_kecamatan']);

        Schema::dropIfExists('kecamatans');
    }

    public function down(): void
    {
        Schema::create('kecamatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        $withForeignKeys = DB::getDriverName() !== 'sqlite';

        Schema::table('pelanggans', function (Blueprint $table) use ($withForeignKeys) {
            $table->unsignedBigInteger('kecamatan_id')->nullable();
            $table->string('daerah_kecamatan')->default('');
            $table->unique(['kecamatan_id', 'nama_wajib_pajak']);

            if ($withForeignKeys) {
                $table->foreign('kecamatan_id')->references('id')->on('kecamatans')->nullOnDelete();
            }
        });

        Schema::table('retribusis', function (Blueprint $table) use ($withForeignKeys) {
            $table->unsignedBigInteger('kecamatan_id')->nullable();
            $table->string('daerah_kecamatan')->default('');

            if ($withForeignKeys) {
                $table->foreign('kecamatan_id')->references('id')->on('kecamatans')->nullOnDelete();
            }
        });
    }

    private function dropForeignKeyIfPresent(string $tableName, string $columnName): void
    {
        if (! Schema::hasColumn($tableName, $columnName)) {
            return;
        }

        $foreignKey = collect(Schema::getForeignKeys($tableName))
            ->first(fn (array $key) => in_array($columnName, $key['columns'], true));

        if ($foreignKey) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropForeign($foreignKey['name']));
        }
    }

    private function dropColumnsIfPresent(string $tableName, array $columns): void
    {
        $existingColumns = array_values(array_filter(
            $columns,
            fn (string $column) => Schema::hasColumn($tableName, $column)
        ));

        if ($existingColumns) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($existingColumns));
        }
    }

    private function dropUniqueIndexIfPresent(string $tableName, array $columns): void
    {
        $index = collect(Schema::getIndexes($tableName))
            ->first(fn (array $index) => $index['unique'] && $index['columns'] === $columns);

        if ($index) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropUnique($index['name']));
        }
    }
};
