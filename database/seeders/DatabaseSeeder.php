<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CaseSeeder::class,
            KasusNyataSeeder::class,
            KronologiNyataSeeder::class,
        ]);

        Artisan::call('cases:assign'); // kasus lama yang belum selesai wajib punya petugas
    }
}
