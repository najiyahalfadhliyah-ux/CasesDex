<?php

namespace Tests\Feature;

use App\Models\TimelineEvent;
use App\Models\User;
use Database\Seeders\KasusNyataSeeder;
use Database\Seeders\KronologiNyataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KronologiNyataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_baris_masuk_dan_tidak_dobel_saat_dijalankan_ulang(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->seed(KasusNyataSeeder::class);

        $file = fopen(database_path('seeders/data/kronologi_nyata.csv'), 'r');
        fgetcsv($file, escape: '');
        $total = 0;
        while ($row = fgetcsv($file, escape: '')) {
            $total++;
            $this->assertCount(5, $row, "Baris {$total}");
            $this->assertSame($row[1], date('Y-m-d', strtotime($row[1])), "Tanggal baris {$total}");
            $this->assertStringStartsWith('https://', $row[4], "Sumber baris {$total}");
        }
        fclose($file);

        $this->seed(KronologiNyataSeeder::class);
        $this->assertSame($total, TimelineEvent::count());

        $this->seed(KronologiNyataSeeder::class);
        $this->assertSame($total, TimelineEvent::count());
    }
}
