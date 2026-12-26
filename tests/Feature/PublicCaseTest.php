<?php

namespace Tests\Feature;

use App\Models\CaseRecord;
use App\Models\Evidence;
use App\Models\Suspect;
use App\Models\TimelineEvent;
use App\Models\User;
use Database\Seeders\KasusNyataSeeder;
use Database\Seeders\KronologiNyataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicCaseTest extends TestCase
{
    use RefreshDatabase;

    private function oldCase(array $data = []): CaseRecord
    {
        return CaseRecord::factory()->create($data + ['investigation_start_date' => today()->subMonths(7)]);
    }

    public function test_hanya_kasus_lebih_dari_6_bulan_dan_aktif_yang_tampil(): void
    {
        $this->travelTo('2026-12-26');
        $lama = $this->oldCase(['title' => 'Kasus Lama', 'investigation_start_date' => '2026-06-25']);
        $pas = $this->oldCase(['title' => 'Kasus Pas Enam Bulan', 'investigation_start_date' => '2026-06-26']);
        $nonaktif = $this->oldCase(['title' => 'Kasus Nonaktif']);
        $nonaktif->delete();

        $this->get('/public-cases')->assertOk()->assertSee('Kasus Lama')
            ->assertDontSee('Kasus Pas Enam Bulan')->assertDontSee('Kasus Nonaktif');

        $this->get("/public-cases/{$lama->case_number}")->assertOk();
        $this->get("/public-cases/{$pas->case_number}")->assertNotFound();
        $this->get("/public-cases/{$nonaktif->case_number}")->assertNotFound();
        $this->get('/public-cases/TIDAK-ADA')->assertNotFound();

        // Admin pun mendapat 404 di halaman publik
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get("/public-cases/{$pas->case_number}")->assertNotFound();
    }

    public function test_detail_menampilkan_isi_publik_tanpa_data_internal(): void
    {
        $petugas = User::factory()->create(['name' => 'Nama Rahasia', 'username' => 'user_rahasia', 'email' => 'rahasia@arsip.test']);
        $case = $this->oldCase([
            'assigned_to' => $petugas->id, 'created_by' => $petugas->id, 'location' => 'Jalan Rahasia 1',
            'summary' => 'Isi ringkasan', 'investigators' => 'Penyidik Sumber', 'sources' => 'https://contoh.test/berita',
        ]);
        $base = ['case_id' => $case->id, 'uploaded_by' => $petugas->id];
        Evidence::create($base + ['type' => 'digital', 'name' => 'Bukti Tampil', 'description' => 'Deskripsi tampil', 'notes' => 'Catatan internal',
            'storage_location' => 'Lemari Rahasia', 'file_path' => 'evidence/acak.pdf', 'original_name' => 'asli-rahasia.pdf', 'sha256_hash' => str_repeat('a', 64)]);
        Evidence::create($base + ['type' => 'fisik', 'name' => 'Bukti Nonaktif', 'is_active' => false]);
        Suspect::create(['case_id' => $case->id, 'name' => 'Pihak Dewasa']);
        Suspect::create(['case_id' => $case->id, 'name' => 'Nama Anak', 'is_minor' => true]);
        Suspect::create(['case_id' => $case->id, 'name' => 'Pihak Nonaktif', 'is_active' => false]);
        $event = ['case_id' => $case->id, 'recorded_by' => $petugas->id, 'event_time' => '2026-01-01'];
        TimelineEvent::create($event + ['title' => 'Peristiwa Tampil']);
        TimelineEvent::create($event + ['title' => 'Peristiwa Nonaktif', 'is_active' => false]);

        $response = $this->get("/public-cases/{$case->case_number}")->assertOk()
            ->assertSee('Dugaan, belum ada putusan final')
            ->assertSee('Belum diverifikasi') // dugaan motif kosong
            ->assertSee('href="https://contoh.test/berita"', false);

        foreach (['Isi ringkasan', 'Penyidik Sumber', 'Bukti Tampil', 'Digital', 'Deskripsi tampil', 'Pihak Dewasa', 'Nama tidak dicantumkan', 'Peristiwa Tampil'] as $text) {
            $response->assertSee($text);
        }
        foreach (['Nama Rahasia', 'user_rahasia', 'rahasia@arsip.test', 'Jalan Rahasia', 'Catatan internal', 'Lemari Rahasia', 'acak.pdf',
            'asli-rahasia', 'aaaaaaaa', 'Nama Anak', 'Bukti Nonaktif', 'Pihak Nonaktif', 'Peristiwa Nonaktif', '<form', '/evidence/'] as $text) {
            $response->assertDontSee($text, false);
        }

        $case->update(['status' => 'selesai']);
        $this->get("/public-cases/{$case->case_number}")->assertDontSee('Dugaan, belum ada putusan final');
    }

    public function test_tamu_tidak_bisa_membuka_berkas_atau_mengubah_data(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('evidence/acak.pdf', 'isi');
        $case = $this->oldCase();
        $evidence = Evidence::create(['case_id' => $case->id, 'uploaded_by' => $case->created_by, 'type' => 'digital', 'name' => 'Bukti',
            'file_path' => 'evidence/acak.pdf', 'original_name' => 'asli.pdf', 'sha256_hash' => str_repeat('a', 64)]);

        // Link bertanda tangan yang sah pun tetap butuh login
        $this->get(URL::temporarySignedRoute('evidence.download', now()->addMinutes(5), $evidence))->assertRedirect('/login');
        $this->get("/evidence/{$evidence->id}")->assertRedirect('/login');
        $this->get('/storage/evidence/acak.pdf')->assertForbidden();

        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->$method("/public-cases/{$case->case_number}")->assertMethodNotAllowed();
        }
        $this->put("/cases/{$case->id}", ['title' => 'Diubah'])->assertRedirect('/login');
        $this->delete("/cases/{$case->id}")->assertRedirect('/login');
        $this->post("/cases/{$case->id}/evidence")->assertRedirect('/login');
        $this->assertSame($case->title, $case->fresh()->title);
        $this->assertNotSoftDeleted($case);
    }

    public function test_landing_page_punya_tombol_arsip_publik(): void
    {
        $this->get('/')->assertOk()->assertSee('href="'.route('public-cases.index').'"', false);
    }

    public function test_link_login_hanya_ada_di_footer_halaman_publik(): void
    {
        $case = $this->oldCase();

        foreach (['/', '/public-cases', "/public-cases/{$case->case_number}"] as $url) {
            $html = $this->get($url)->assertOk()->assertSee('Masuk petugas')->getContent();
            $this->assertSame(1, substr_count($html, 'href="'.route('login').'"'));
            $this->assertGreaterThan(strpos($html, '<footer'), strpos($html, 'href="'.route('login').'"'));
        }
    }

    public function test_grafik_dekade_hanya_dari_kasus_publik_dan_dekade_kosong_bernilai_nol(): void
    {
        foreach (['1989-12-31', '1990-01-01', '2010-05-05', '2019-05-05'] as $date) {
            $this->oldCase(['incident_date' => $date]);
        }
        $this->oldCase(['incident_date' => '2021-01-01', 'investigation_start_date' => today()]); // belum publik

        $this->get('/')->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['by_decade'] === [1980 => 1, 1990 => 1, 2000 => 0, 2010 => 2]);
    }

    public function test_landing_page_hanya_menghitung_kasus_publik(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada kasus yang terbuka untuk publik'); // database kosong

        $this->oldCase(['title' => 'Kasus Terbuka', 'category' => 'Penipuan', 'status' => 'selesai']);
        $this->oldCase(['title' => 'Kasus Baru', 'category' => 'Pencurian', 'investigation_start_date' => today()]);
        $this->oldCase(['title' => 'Kasus Nonaktif', 'category' => 'Perusakan'])->delete();

        $this->get('/')->assertOk()->assertSee('Kasus Terbuka')
            ->assertDontSee('Kasus Baru')->assertDontSee('Kasus Nonaktif')
            ->assertDontSee('Pencurian')->assertDontSee('Perusakan')
            ->assertViewHas('stats', fn ($s) => $s['summary']['total'] === 1 && $s['summary']['selesai'] === 1
                && $s['by_category'] === ['Penipuan' => 1] && array_sum($s['by_year']) === 1);

        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/dashboard');
    }

    public function test_pencarian_publik_hanya_ke_judul_dan_nomor_kasus_publik(): void
    {
        $case = $this->oldCase(['title' => 'Kasus Bank Lama', 'category' => 'Penipuan']);
        $this->oldCase(['title' => 'Kasus Bank Baru', 'investigation_start_date' => today()]);
        $this->oldCase(['title' => 'Kasus Toko', 'category' => 'Lainnya']);
        Evidence::create(['case_id' => $case->id, 'uploaded_by' => $case->created_by, 'type' => 'digital', 'name' => 'Bukti', 'original_name' => 'rahasia.pdf']);

        $this->get('/public-cases?q=Bank')->assertSee('Kasus Bank Lama')->assertDontSee('Kasus Bank Baru')->assertDontSee('Kasus Toko');
        $this->get("/public-cases?q={$case->case_number}")->assertSee('Kasus Bank Lama')->assertDontSee('Kasus Toko');
        $this->get('/public-cases?category=Lainnya')->assertSee('Kasus Toko')->assertDontSee('Kasus Bank Lama');
        $this->get('/public-cases?q=rahasia')->assertSee('Tidak ada kasus publik yang cocok')->assertDontSee('Kasus Bank Lama');
    }

    public function test_filter_tahun_status_dan_negara_di_arsip_publik(): void
    {
        $petugas = User::factory()->create(['name' => 'Nama Petugas Rahasia']);
        $this->oldCase(['title' => 'Kasus Lawas', 'incident_date' => '1965-01-01', 'status' => 'selesai', 'description' => "Kategori asal: X\nNegara: Jepang\nPutusan: Y",
            'assigned_to' => $petugas->id]);
        $this->oldCase(['title' => 'Kasus Modern', 'incident_date' => '2020-01-01', 'status' => 'dalam_penanganan', 'description' => 'Tanpa baris negara']);
        $this->oldCase(['title' => 'Kasus Belum Publik', 'incident_date' => '2021-01-01', 'investigation_start_date' => today()]);

        $this->get('/public-cases')->assertSee('Jepang')->assertSee('Belum diverifikasi')->assertDontSee('Nama Petugas Rahasia')
            ->assertViewHas('years', fn ($years) => $years->all() === ['2020', '1965']); // tahun kasus yang belum publik tidak bocor
        $this->get('/public-cases?year=1965')->assertSee('Kasus Lawas')->assertDontSee('Kasus Modern');
        $this->get('/public-cases?status=dalam_penanganan')->assertSee('Kasus Modern')->assertDontSee('Kasus Lawas');
        $this->get('/public-cases?year=2021')->assertDontSee('Kasus Belum Publik');
    }

    public function test_kasus_nyata_belum_selesai_tidak_menyebut_siapa_pun_bersalah(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->seed([KasusNyataSeeder::class, KronologiNyataSeeder::class]);

        $cases = CaseRecord::where('status', '!=', 'selesai')->pluck('case_number');
        $this->assertCount(15, $cases);
        foreach ($cases as $number) {
            $this->get("/public-cases/{$number}")->assertOk()->assertSee('Dugaan, belum ada putusan final')->assertDontSee('bersalah');
        }
    }
}
