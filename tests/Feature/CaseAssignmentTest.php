<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Evidence;
use App\Models\TimelineEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-26'); // kasus dari factory mulai 2026-01-11: sudah lebih dari 6 bulan
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->petugas = User::factory()->create();
    }

    public function test_pembagian_merata_hanya_untuk_kasus_yang_wajib_punya_petugas(): void
    {
        $kedua = User::factory()->create();
        $nonaktif = User::factory()->create(['is_active' => false]);
        $tetap = CaseRecord::factory()->create(['assigned_to' => $this->petugas->id]);
        $lama = CaseRecord::factory(4)->create(['updated_at' => '2026-08-01']);
        $milikNonaktif = CaseRecord::factory()->create(['assigned_to' => $nonaktif->id]);
        $selesai = CaseRecord::factory()->create(['status' => 'selesai']);
        $baru = CaseRecord::factory()->create(['investigation_start_date' => '2026-12-01']);

        $this->artisan('cases:assign')->assertSuccessful();

        $this->assertSame(3, $this->petugas->assignedCases()->count());
        $this->assertSame(3, $kedua->assignedCases()->count());
        $this->assertSame($this->petugas->id, $tetap->fresh()->assigned_to);
        $this->assertNotSame($nonaktif->id, $milikNonaktif->fresh()->assigned_to);
        $this->assertNull($selesai->fresh()->assigned_to);
        $this->assertNull($baru->fresh()->assigned_to);
        $this->assertSame('2026-08-01', $lama[0]->fresh()->updated_at->format('Y-m-d')); // penugasan bukan pembaruan
        $this->assertSame(5, AuditLog::where('action', 'case.assigned')->count());

        $this->artisan('cases:assign')->assertSuccessful(); // dijalankan ulang: tidak ada yang pindah
        $this->assertSame(5, AuditLog::where('action', 'case.assigned')->count());
    }

    public function test_pembagian_berhenti_jika_tidak_ada_petugas_aktif(): void
    {
        $this->petugas->update(['is_active' => false]);
        $case = CaseRecord::factory()->create();

        $this->artisan('cases:assign')->assertFailed();
        $this->assertNull($case->fresh()->assigned_to);
    }

    public function test_kasus_lama_belum_selesai_wajib_punya_petugas(): void
    {
        $payload = ['title' => 'Kasus', 'category' => 'Lainnya', 'location' => 'Kota', 'description' => 'Isi',
            'incident_date' => '2026-01-01', 'investigation_start_date' => '2026-01-01', 'status' => 'dalam_penanganan', 'assigned_to' => ''];
        $this->actingAs($this->admin);

        $this->post('/cases', $payload)->assertSessionHasErrors('assigned_to');
        $this->post('/cases', ['investigation_start_date' => '2026-12-01'] + $payload)->assertSessionHasNoErrors();
        $this->post('/cases', ['assigned_to' => $this->petugas->id] + $payload)->assertSessionHasNoErrors();

        $case = CaseRecord::factory()->create(['assigned_to' => $this->petugas->id]);
        $this->put("/cases/{$case->id}", $payload + ['archive_deadline' => '2026-07-01'])->assertSessionHasErrors('assigned_to');
        $this->assertSame($this->petugas->id, $case->fresh()->assigned_to);

        // Membuka lagi kasus selesai yang tidak punya petugas
        $selesai = CaseRecord::factory()->create(['status' => 'selesai']);
        $this->patch("/cases/{$selesai->id}/status", ['status' => 'dalam_penanganan'])->assertSessionHasErrors('status');
        $this->patch("/cases/{$selesai->id}/status", ['status' => 'ditutup'])->assertSessionHasNoErrors();
    }

    public function test_dashboard_admin_menampilkan_belum_ditugaskan_dan_petugas_tidak(): void
    {
        $tanpa = CaseRecord::factory()->create();
        $nonaktif = CaseRecord::factory()->create(['assigned_to' => User::factory()->create(['is_active' => false])->id]);
        CaseRecord::factory()->create(['assigned_to' => $this->petugas->id]);
        CaseRecord::factory()->create(['status' => 'selesai']);

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('Belum ditugaskan (2)')
            ->assertViewHas('unassigned', fn ($c) => $c->pluck('id')->sort()->values()->all() === [$tanpa->id, $nonaktif->id]);
        $this->actingAs($this->petugas)->get('/dashboard')->assertOk()
            ->assertDontSee('Belum ditugaskan (')->assertDontSee($tanpa->case_number)->assertViewHas('unassigned', fn ($c) => $c->isEmpty());
    }

    public function test_dashboard_petugas_mengurutkan_kasus_yang_paling_lama_tidak_diperbarui(): void
    {
        $milik = ['assigned_to' => $this->petugas->id];
        $a = CaseRecord::factory()->create($milik + ['updated_at' => '2026-05-01']);
        $b = CaseRecord::factory()->create($milik + ['updated_at' => '2026-06-01']);
        CaseRecord::factory()->create($milik + ['status' => 'selesai', 'updated_at' => '2026-01-01']);
        $orangLain = CaseRecord::factory()->create(['assigned_to' => User::factory()->create()->id, 'updated_at' => '2026-01-01']);

        $urutan = fn (array $ids) => fn ($c) => $c->pluck('id')->all() === $ids;
        $this->actingAs($this->petugas)->get('/dashboard')->assertSee('Perlu diperbarui (2)')
            ->assertDontSee($orangLain->case_number)->assertViewHas('outdated', $urutan([$a->id, $b->id]));

        // Menambah kronologi atau bukti dihitung sebagai pembaruan kasus
        TimelineEvent::create(['case_id' => $a->id, 'event_time' => now(), 'title' => 'Baru', 'recorded_by' => $this->petugas->id]);
        $this->get('/dashboard')->assertViewHas('outdated', $urutan([$b->id, $a->id]));
        $this->travel(1)->days();
        Evidence::create(['case_id' => $b->id, 'type' => 'fisik', 'name' => 'Pisau', 'uploaded_by' => $this->petugas->id]);
        $this->get('/dashboard')->assertViewHas('outdated', $urutan([$a->id, $b->id]));
    }

    public function test_petugas_hanya_bisa_memperbarui_kasus_yang_ditugaskan(): void
    {
        $milik = CaseRecord::factory()->create(['assigned_to' => $this->petugas->id]);
        $lain = CaseRecord::factory()->create(['assigned_to' => User::factory()->create()->id]);
        $aksi = [
            ['patch', 'status', ['status' => 'ditangguhkan']],
            ['patch', 'analysis', ['summary' => 'Ringkasan baru', 'suspected_motive' => 'Motif baru']],
            ['post', 'timeline-events', ['event_time' => '2026-02-01 10:00', 'title' => 'Peristiwa', 'description' => 'Isi']],
            ['post', 'evidence', ['type' => 'fisik', 'name' => 'Bukti', 'recorded_date' => '2026-02-01', 'storage_location' => 'Lemari']],
        ];

        $this->actingAs($this->petugas);
        foreach ($aksi as [$method, $path, $data]) {
            $this->$method("/cases/{$lain->id}/{$path}", $data)->assertForbidden();
            $this->$method("/cases/{$milik->id}/{$path}", $data)->assertRedirect()->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('cases', ['id' => $milik->id, 'status' => 'ditangguhkan', 'summary' => 'Ringkasan baru', 'suspected_motive' => 'Motif baru']);
        $this->assertSame([1, 1], [$milik->timelineEvents()->count(), $milik->evidence()->count()]);
        $this->assertSame([0, 0], [$lain->timelineEvents()->count(), $lain->evidence()->count()]);
    }
}
