<?php

namespace Tests\Feature;

use App\Models\CaseRecord;
use App\Models\Suspect;
use App\Models\User;
use Database\Seeders\KasusNyataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasusNyataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_baris_masuk_dan_aman_dijalankan_ulang(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->seed(KasusNyataSeeder::class);
        CaseRecord::where('case_number', 'ARS-2016-2')->first()->delete();
        $this->seed(KasusNyataSeeder::class);

        $this->assertSame(63, CaseRecord::withTrashed()->count());
        $this->assertSame(64, Suspect::count()); // kasus no. 8 punya dua pihak

        // Semua kolom keterangan terisi, dan sumber hanya berisi URL
        foreach (CaseRecord::withTrashed()->get() as $case) {
            foreach (['summary', 'suspected_motive', 'evidence_notes', 'investigators'] as $field) {
                $this->assertNotEmpty($case->$field, "{$case->case_number}: {$field}");
            }
            foreach (explode("\n", $case->sources) as $url) {
                $this->assertStringStartsWith('http', $url, $case->case_number);
            }
        }

        $status = CaseRecord::withTrashed()->pluck('status', 'case_number');
        $this->assertSame('selesai', $status['ARS-2022-1']);          // kasasi
        $this->assertSame('dalam_penanganan', $status['ARS-2021-7']); // sidang ulang
        $this->assertSame('dalam_penanganan', $status['ARS-2019-13']); // "belum" di kolom verifikasi
        $this->assertSame('selesai', $status['ARS-2022-37']);         // kasasi dan PK
        $this->assertSame('dalam_penanganan', $status['ARS-2023-45']); // kasasi belum dicek
        $this->assertSame('selesai', $status['ARS-2010-57']);         // PK ditolak
    }

    public function test_detail_menampilkan_info_sumber_untuk_admin_dan_petugas_yang_ditugaskan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $this->seed(KasusNyataSeeder::class);
        $case = CaseRecord::where('case_number', 'ARS-2020-63')->firstOrFail();
        $case->update(['assigned_to' => $petugas->id]);

        foreach ([$admin, $petugas] as $user) {
            $this->actingAs($user)->get(route('cases.show', $case))->assertOk()
                ->assertSee($case->evidence_notes)
                ->assertSee($case->investigators)
                ->assertSee('href="'.e(explode("\n", $case->sources)[0]).'"', false);
        }

        $lain = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($lain)->get(route('cases.show', $case))->assertForbidden();
    }
}
