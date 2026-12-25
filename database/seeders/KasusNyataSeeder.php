<?php

namespace Database\Seeders;

use App\Models\CaseRecord;
use App\Models\Suspect;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Kasus nyata dari CSV (sumber berita publik). Aman dijalankan ulang: updateOrCreate per nomor kasus.
class KasusNyataSeeder extends Seeder
{
    // Kategori CSV => CaseRecord::CATEGORIES. Yang tidak ada di sini masuk "Lainnya"; kategori asli dicatat di deskripsi.
    private const CATEGORIES = ['Siber' => 'Kejahatan Siber', 'Penipuan' => 'Penipuan'];

    public function run(): void
    {
        $adminId = User::where('role', 'admin')->firstOrFail()->id;

        DB::transaction(function () use ($adminId) {
            foreach ($this->rows() as $row) {
                $this->seedCase($row, $adminId);
            }
        });
    }

    private function seedCase(array $row, int $adminId): void
    {
        $verdict = $row['putusan'].' | '.$row['verifikasi'];
        // Putusan tingkat PN saja belum tentu final, jadi ikut dianggap belum selesai
        $open = preg_match('/belum|sidang ulang|^PN:/i', $verdict) === 1;
        $start = $row['tahun_perkiraan'].'-01-01';

        // withTrashed: kasus yang sudah dinonaktifkan tetap ditemukan, tidak bentrok dengan index unique
        $case = CaseRecord::withTrashed()->updateOrCreate(
            ['case_number' => "ARS-{$row['tahun_perkiraan']}-{$row['no']}"],
            [
                'title' => $row['judul'],
                'category' => self::CATEGORIES[$row['kategori']] ?? 'Lainnya',
                'incident_date' => $start,
                'recorded_date' => '2026-12-25', // tanggal CSV disusun; tetap, agar tidak berubah saat dijalankan ulang
                'investigation_start_date' => $start,
                'location' => 'Belum diverifikasi',
                'description' => implode("\n", array_filter([
                    "Kategori asal: {$row['kategori']}",
                    "Negara: {$row['negara']}",
                    "Putusan: {$row['putusan']}",
                    "Verifikasi: {$row['verifikasi']}",
                    'Catatan: tanggal kejadian dan mulai investigasi adalah perkiraan (hanya tahun yang diketahui).',
                    $open ? 'Catatan: perlu diverifikasi, putusan belum final atau belum dicek sampai tingkat akhir.' : null,
                ])),
                'summary' => $row['ringkasan'] ?: 'Belum diverifikasi',
                'suspected_motive' => $row['dugaan_motif'] ?: 'Belum diverifikasi',
                'evidence_notes' => $row['barang_bukti'] ?: 'Belum diverifikasi',
                'investigators' => $row['penyidik'] ?: 'Belum diverifikasi',
                // Hanya URL http(s), karena ditampilkan sebagai link; "Belum diverifikasi" ikut terbuang
                'sources' => implode("\n", preg_grep('#^https?://#', explode(' | ', "{$row['sumber']} | {$row['sumber_tambahan']}"))),
                'status' => $open ? 'dalam_penanganan' : 'selesai',
                'archive_deadline' => $row['tahun_perkiraan'].'-07-01', // mulai investigasi + 6 bulan
                'created_by' => $adminId,
            ],
        );

        // Tanpa putusan yang sudah dicek (atau putusannya dibatalkan), jangan tandai "Ada putusan pengadilan"
        $unproven = preg_match('/belum (final|diverifikasi)|pengetahuan umum/i', $verdict) === 1;

        foreach (explode(' dan ', $row['pihak']) as $name) {
            Suspect::updateOrCreate(
                ['case_id' => $case->id, 'name' => $name],
                [
                    'legal_status' => $unproven ? 'dugaan' : 'putusan',
                    'relation_description' => "Putusan menurut sumber: {$row['putusan']} (verifikasi: {$row['verifikasi']})",
                ],
            );
        }
    }

    /** @return list<array<string, string>> */
    private function rows(): array
    {
        $file = fopen(database_path('seeders/data/kasus_nyata.csv'), 'r');
        $header = fgetcsv($file, escape: '');
        $header[0] = str_replace("\u{FEFF}", '', $header[0]); // buang BOM

        $rows = [];
        while ($line = fgetcsv($file, escape: '')) {
            $rows[] = array_combine($header, $line);
        }
        fclose($file);

        return $rows;
    }
}
