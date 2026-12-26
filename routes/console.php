<?php

use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bagi kasus yang wajib punya petugas ke petugas aktif dengan beban paling sedikit. Aman dijalankan ulang.
Artisan::command('cases:assign', function () {
    $officers = User::where('role', 'petugas')->where('is_active', true)
        ->withCount(['assignedCases' => fn ($q) => $q->whereIn('status', CaseRecord::OPEN_STATUSES)])
        ->orderBy('id')->get();

    if ($officers->isEmpty()) {
        $this->error('Tidak ada petugas aktif. Tambahkan petugas dulu.');

        return 1;
    }

    $total = DB::transaction(function () use ($officers) {
        $cases = CaseRecord::needsOfficer()->orderBy('case_number')->get();

        foreach ($cases as $case) {
            $officer = $officers->sortBy('assigned_cases_count')->first();
            $case->timestamps = false; // penugasan bukan pembaruan isi, urutan "Perlu diperbarui" tetap
            $case->update(['assigned_to' => $officer->id]); // lewat Eloquent supaya masuk audit log
            $officer->assigned_cases_count++;
        }

        return $cases->count();
    });

    $this->info("{$total} kasus ditugaskan.");
    $this->table(['Petugas', 'Kasus belum selesai'], $officers->map(fn ($o) => [$o->username, $o->assigned_cases_count]));
})->purpose('Bagi kasus lebih dari 6 bulan yang belum selesai ke petugas aktif secara merata');
