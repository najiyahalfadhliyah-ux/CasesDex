<?php

namespace App\Http\Controllers;

use App\Http\Requests\CaseSearchRequest;
use App\Models\CaseRecord;
use App\Services\CaseStatistics;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Arsip publik (tanpa login, hanya baca). Kolom dipilih satu per satu supaya akun petugas, lokasi,
// catatan internal, hash, dan path berkas tidak pernah ikut terambil dari database.
class PublicCaseController extends Controller
{
    // Landing page: angka, grafik, dan kartu hanya dari kasus publik
    public function home(CaseStatistics $statistics): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        $stats = $statistics->summarize(CaseRecord::publiclyVisible());
        $stats['by_category'] = array_filter($stats['by_category']); // kategori tanpa kasus publik tidak ditawarkan

        // Grafik per dekade: jumlahkan per tahun; dekade tanpa kasus tetap 0 supaya jarak di sumbu x benar
        $decades = array_map(fn ($year) => intdiv((int) $year, 10) * 10, array_keys($stats['by_year']));
        $stats['by_decade'] = $decades ? array_fill_keys(range(min($decades), max($decades), 10), 0) : [];
        foreach ($stats['by_year'] as $year => $count) {
            $stats['by_decade'][intdiv((int) $year, 10) * 10] += $count;
        }

        return view('welcome', [
            'stats' => $stats,
            'recent' => CaseRecord::publiclyVisible()->latest('updated_at')->orderByDesc('id')->limit(6)
                ->get(['id', 'case_number', 'title', 'category', 'status', 'updated_at']),
        ]);
    }

    public function index(CaseSearchRequest $request): View
    {
        $filters = array_filter($request->safe()->only(['q', 'category', 'year', 'status', 'per_page']));

        return view('public-cases.index', [
            'filters' => $filters,
            'years' => CaseRecord::publiclyVisible()->orderByDesc('incident_date')->pluck('incident_date')->map->format('Y')->unique()->values(),
            // Bukan scopeFilter(): scope itu ikut mencari nama berkas bukti, yang tidak boleh terungkap ke publik
            'cases' => CaseRecord::publiclyVisible()
                ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                    ->where('case_number', 'like', "%{$term}%")->orWhere('title', 'like', "%{$term}%")))
                ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
                ->when($filters['year'] ?? null, fn ($q, $year) => $q->whereYear('incident_date', $year))
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->orderByDesc('investigation_start_date')->orderBy('case_number')
                ->paginate((int) ($filters['per_page'] ?? CaseSearchRequest::PER_PAGE[0]),
                    ['id', 'case_number', 'title', 'category', 'status', 'incident_date', 'description', 'updated_at'])->withQueryString(),
        ]);
    }

    public function show(string $caseNumber): View
    {
        $case = CaseRecord::publiclyVisible()
            ->select(['id', 'case_number', 'title', 'category', 'status', 'incident_date', 'investigation_start_date', 'completed_date',
                'description', 'summary', 'suspected_motive', 'evidence_notes', 'investigators', 'sources'])
            ->with([
                'suspects' => fn ($q) => $q->where('is_active', true)->select(['id', 'case_id', 'name', 'is_minor', 'legal_status', 'relation_description']),
                'evidence' => fn ($q) => $q->where('is_active', true)->select(['id', 'case_id', 'type', 'name', 'description']),
                'timelineEvents' => fn ($q) => $q->where('is_active', true)->select(['id', 'case_id', 'event_time', 'title', 'description']),
            ])
            ->where('case_number', $caseNumber)
            ->firstOrFail(); // belum 6 bulan, nonaktif, atau tidak ada: sama-sama 404

        return view('public-cases.show', compact('case'));
    }
}
