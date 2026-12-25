<?php

namespace Database\Seeders;

use App\Models\CaseRecord;
use App\Models\TimelineEvent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Kronologi kasus nyata dari CSV. Aman dijalankan ulang: kuncinya kasus + tanggal + judul peristiwa.
// Jalankan setelah KasusNyataSeeder.
class KronologiNyataSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('role', 'admin')->firstOrFail()->id;
        $caseIds = CaseRecord::withTrashed()->pluck('id', 'case_number');

        DB::transaction(function () use ($adminId, $caseIds) {
            $file = fopen(database_path('seeders/data/kronologi_nyata.csv'), 'r');
            fgetcsv($file, escape: ''); // lewati judul kolom

            while ($row = fgetcsv($file, escape: '')) {
                [$number, $date, $title, $description, $sources] = $row;

                TimelineEvent::updateOrCreate(
                    [
                        // Nomor yang tidak dikenal menghentikan seeder, supaya salah ketik ketahuan
                        'case_id' => $caseIds[$number] ?? throw new \RuntimeException("Kasus {$number} tidak ditemukan."),
                        'event_time' => "{$date} 00:00:00", // sumber jarang menyebut jam
                        'title' => $title,
                    ],
                    [
                        'description' => $description."\nSumber: ".str_replace(' | ', "\n", $sources),
                        'recorded_by' => $adminId,
                    ],
                );
            }
            fclose($file);
        });
    }
}
