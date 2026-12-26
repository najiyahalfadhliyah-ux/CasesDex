<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Dicek sebelum membuat akun apa pun, supaya tidak terisi setengah
        if (blank(config('seeder.admin_password')) || blank(config('seeder.petugas_password'))) {
            throw new RuntimeException('UserSeeder berhenti: isi SEED_ADMIN_PASSWORD dan SEED_PETUGAS_PASSWORD di file .env. Jika config pernah di-cache, jalankan php artisan config:clear.');
        }

        User::create([
            'name' => 'Admin Arsip',
            'email' => 'admin@arsip.test',
            'username' => 'admin',
            'password' => config('seeder.admin_password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Nama sementara; tiap petugas menggantinya sendiri di Pengaturan akun
        foreach (['Satu', 'Dua', 'Tiga', 'Empat', 'Lima'] as $i => $name) {
            User::create([
                'name' => "Petugas {$name}",
                'email' => $i === 0 ? 'petugas@arsip.test' : 'petugas'.($i + 1).'@arsip.test',
                'username' => 'petugas'.($i + 1),
                'password' => config('seeder.petugas_password'),
                'role' => 'petugas',
                'is_active' => true,
            ]);
        }
    }
}
