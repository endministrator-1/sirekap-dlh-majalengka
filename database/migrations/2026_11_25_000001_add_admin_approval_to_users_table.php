<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->timestamp('approved_at')->nullable();
        });

        DB::table('users')->whereNull('approved_at')->update([
            'approved_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
        ]);

        DB::table('users')->where('email', 'admin@dlhmajalengka.go.id')->update([
            'is_admin' => true,
            'approved_at' => DB::raw('COALESCE(approved_at, CURRENT_TIMESTAMP)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'approved_at']);
        });
    }
};
