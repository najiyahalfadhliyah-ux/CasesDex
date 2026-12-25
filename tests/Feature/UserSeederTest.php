<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_akun_awal_diambil_dari_config(): void
    {
        config(['seeder.admin_password' => 'rahasia-admin', 'seeder.petugas_password' => 'rahasia-petugas']);

        $this->seed(UserSeeder::class);

        $this->assertTrue(Hash::check('rahasia-admin', User::where('username', 'admin')->value('password')));
        $this->assertTrue(Hash::check('rahasia-petugas', User::where('username', 'petugas1')->value('password')));
    }

    public function test_seeder_berhenti_tanpa_membuat_akun_jika_salah_satu_password_kosong(): void
    {
        foreach (['admin_password', 'petugas_password'] as $kosong) {
            config(['seeder.admin_password' => 'terisi', 'seeder.petugas_password' => 'terisi', "seeder.{$kosong}" => '']);

            try {
                $this->seed(UserSeeder::class);
                $this->fail("Seeder seharusnya berhenti saat {$kosong} kosong.");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('SEED_ADMIN_PASSWORD', $e->getMessage());
            }

            $this->assertSame(0, User::count());
        }
    }
}
