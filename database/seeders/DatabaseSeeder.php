<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@dlhmajalengka.go.id'],
            [
                'name' => 'Petugas DLH Majalengka',
                'password' => Hash::make('admin123'),
            ]
        );

        $this->call(WajibPajakSeeder::class);
    }
}
