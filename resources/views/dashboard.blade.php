@extends('layouts.app')

@section('title', 'Dashboard - CasesDex')
@section('heading', 'Dashboard')

@use('App\Models\CaseRecord')
@php
    $isAdmin = auth()->user()->role === 'admin';
    $summary = $stats['summary'];
    $hasData = $summary['total'] > 0;
    $percent = fn (int $n) => $hasData ? round($n / $summary['total'] * 100) : 0;
    // Teks alternatif grafik: "label n kasus, ..."
    $describe = fn (array $rows, array $labels = []) => collect($rows)->map(fn ($n, $k) => ($labels[$k] ?? $k)." {$n} kasus")->implode(', ');
@endphp

@section('page')
<div class="dashboard">
    <div class="page-header">
        <div>
            <h1 class="h3 mb-1">Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="text-muted mb-0">{{ $isAdmin ? 'Ringkasan seluruh kasus di sistem.' : 'Ringkasan kasus yang ditugaskan kepada Anda.' }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-button variant="secondary" icon="file-earmark-bar-graph" :href="route('reports.index')">Statistik dan laporan</x-button>
            @can('create', CaseRecord::class)
                <x-button icon="plus-lg" :href="route('cases.create')">Tambah kasus</x-button>
            @endcan
        </div>
    </div>

    {{-- Kartu ringkasan: 1 kolom di ponsel, 2 di tablet, 4 di desktop --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['folder2', 'Total kasus', $summary['total'], $isAdmin ? 'Seluruh kasus aktif dan arsip' : 'Kasus yang ditugaskan kepada Anda'],
            ['hourglass-split', 'Dalam penanganan', $summary['dalam_penanganan'], $percent($summary['dalam_penanganan']).'% dari total'],
            ['check2-circle', 'Selesai', $summary['selesai'], $percent($summary['selesai']).'% dari total'],
            ['archive', 'Diarsipkan', $summary['diarsipkan'], $percent($summary['diarsipkan']).'% dari total'],
        ] as [$icon, $label, $value, $note])
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="stat-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></div>
                    <div class="min-w-0">
                        <div class="stat-label">{{ $label }}</div>
                        <div class="stat-value">{{ $value }}</div>
                        <div class="stat-note">{{ $note }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($isAdmin)
        <x-card title="Belum ditugaskan ({{ $unassigned->count() }})" :body="false" class="mb-4">
            <x-table caption="Kasus lebih dari 6 bulan, belum selesai, tanpa petugas aktif">
                <x-slot:head>
                    <tr>
                        <th scope="col">No. kasus</th>
                        <th scope="col">Judul</th>
                        <th scope="col">Petugas</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </x-slot:head>
                @forelse ($unassigned as $case)
                    <tr>
                        <td class="text-nowrap"><a href="{{ route('cases.show', $case) }}" class="case-number text-decoration-none">{{ $case->case_number }}</a></td>
                        <td>{{ $case->title }}</td>
                        <td>{{ $case->officer ? "{$case->officer->name} (nonaktif)" : 'Belum ada' }}</td>
                        <td class="text-end">
                            <a href="{{ route('cases.edit', $case) }}#assigned_to" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-person-plus" aria-hidden="true"></i> Tugaskan
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-state">
                            <i class="bi bi-person-check" aria-hidden="true"></i>
                            Semua kasus lebih dari 6 bulan yang belum selesai sudah punya petugas.
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    @else
        <x-card title="Perlu diperbarui ({{ $outdated->count() }})" :body="false" class="mb-4">
            <x-table caption="Kasus Anda yang belum selesai, dari yang paling lama tidak diperbarui">
                <x-slot:head>
                    <tr>
                        <th scope="col">No. kasus</th>
                        <th scope="col">Judul</th>
                        <th scope="col">Status</th>
                        <th scope="col">Terakhir diperbarui</th>
                    </tr>
                </x-slot:head>
                @forelse ($outdated as $case)
                    <tr>
                        <td class="text-nowrap"><a href="{{ route('cases.show', $case) }}" class="case-number text-decoration-none">{{ $case->case_number }}</a></td>
                        <td>{{ $case->title }}</td>
                        <td class="text-nowrap"><x-status-badge :status="$case->status" /></td>
                        <td class="text-nowrap tabular-nums">{{ $case->updated_at->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-state">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            Tidak ada kasus Anda yang perlu diperbarui.
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    @endif

    @if ($hasData)
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <x-card title="Kasus per tahun kejadian" class="h-100">
                    <div class="chart-box chart-box-year">
                        <canvas id="chartTahun" role="img" aria-label="Grafik area jumlah kasus per tahun: {{ $describe($stats['by_year']) }}."></canvas>
                    </div>
                    <details class="chart-data">
                        <summary>Lihat data sebagai tabel</summary>
                        <div class="table-responsive"><x-stat-table :rows="$stats['by_year']" label="Tahun" caption="Kasus per tahun kejadian" /></div>
                    </details>
                </x-card>
            </div>
            <div class="col-lg-4">
                <x-card title="Kasus per kategori" class="h-100">
                    <div class="chart-box chart-box-donut">
                        <div class="donut-total" aria-hidden="true">
                            <span class="donut-total-value">{{ $summary['total'] }}</span>
                            <span class="donut-total-label">Total kasus</span>
                        </div>
                        <canvas id="chartKategori" role="img" aria-label="Grafik lingkaran kasus per kategori: {{ $describe($stats['by_category']) }}."></canvas>
                    </div>
                    {{-- Legenda sekaligus data lengkap: warna, nama, jumlah, persentase --}}
                    <ul class="chart-legend list-unstyled mb-0">
                        @foreach ($stats['by_category'] as $category => $count)
                            <li>
                                <span class="chart-legend-dot" style="background: var(--chart-{{ $loop->iteration }})" aria-hidden="true"></span>
                                <span>{{ $category }}</span>
                                <span class="chart-legend-value"><strong>{{ $count }}</strong> ({{ $percent($count) }}%)</span>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        @if ($hasData)
            <div class="col-lg-4">
                <x-card title="Kasus per status" class="h-100">
                    <div class="status-list">
                        {{-- Selesai dan dalam penanganan selalu tampil; status lain hanya bila ada kasusnya --}}
                        @foreach (['selesai', 'dalam_penanganan', 'ditangguhkan', 'ditutup'] as $status)
                            @php($count = $stats['by_status'][$status])
                            @continue($count === 0 && ! in_array($status, ['selesai', 'dalam_penanganan']))
                            <div>
                                <div class="status-list-row">
                                    <x-status-badge :status="$status" />
                                    <span class="tabular-nums"><strong>{{ $count }}</strong> dari {{ $summary['total'] }} kasus ({{ $percent($count) }}%)</span>
                                </div>
                                <div class="progress" role="progressbar" aria-label="{{ CaseRecord::STATUSES[$status] }}" aria-valuenow="{{ $percent($count) }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar" style="width: {{ $percent($count) }}%; background: var(--status-{{ str_replace('_', '-', $status) }})"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>
        @else
            {{-- Belum ada kasus: satu panel ajakan menggantikan ketiga grafik --}}
            <div class="col-lg-8">
                <section class="card h-100 dashboard-empty" aria-labelledby="judul-kosong">
                    <div class="dashboard-empty-icon"><i class="bi bi-folder-plus" aria-hidden="true"></i></div>
                    <h2 class="h5 mb-1" id="judul-kosong">{{ $isAdmin ? 'Belum ada kasus' : 'Belum ada kasus yang ditugaskan' }}</h2>
                    <p class="text-muted mb-0">
                        {{ $isAdmin ? 'Grafik per tahun, kategori, dan status muncul setelah kasus pertama dicatat.' : 'Kasus yang ditugaskan admin kepada Anda akan muncul di sini beserta grafiknya.' }}
                    </p>
                    @can('create', CaseRecord::class)
                        <x-button icon="plus-lg" :href="route('cases.create')" class="mt-3">Tambah kasus pertama</x-button>
                    @endcan
                </section>
            </div>
        @endif

        <div class="{{ $hasData ? 'col-lg-8' : 'col-lg-4' }}">
            <x-card class="h-100">
                <x-slot:actions>
                    <div>
                        <h2 class="card-title">Mendekati tenggat arsip</h2>
                        <p class="text-muted small mb-0 mt-1">Kasus aktif, tenggat 30 hari lagi atau sudah lewat.</p>
                    </div>
                </x-slot:actions>
                @if ($reminders->isNotEmpty())
                    <ul class="list-unstyled reminder-list mb-0">
                        @foreach ($reminders as $case)
                            @php($days = (int) today()->diffInDays($case->archive_deadline, false))
                            <li>
                                <div class="min-w-0">
                                    <a href="{{ route('cases.show', $case) }}" class="case-number text-decoration-none">{{ $case->case_number }}</a>
                                    <div class="small text-break">{{ $case->title }}</div>
                                    <div class="small text-muted tabular-nums">Tenggat {{ $case->archive_deadline->format('d/m/Y') }}</div>
                                </div>
                                @if ($days < 0)
                                    <span class="badge-status badge-tenggat-lewat">Lewat {{ abs($days) }} hari</span>
                                @else
                                    <span class="badge-status badge-tenggat-dekat">{{ $days === 0 ? 'Hari ini' : "Sisa {$days} hari" }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="empty-state">
                        <i class="bi bi-calendar-check" aria-hidden="true"></i>
                        Tidak ada kasus yang mendekati tenggat arsip.
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    <x-card title="Kasus terbaru" :body="false">
        <x-slot:actions>
            <a href="{{ route('cases.index') }}" class="small fw-medium">Lihat semua kasus <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </x-slot:actions>
        <x-table caption="Lima kasus terbaru">
            <x-slot:head>
                <tr>
                    <th scope="col">No. kasus</th>
                    <th scope="col">Judul</th>
                    <th scope="col">Status</th>
                    @if ($isAdmin)
                        <th scope="col" class="d-none d-md-table-cell">Petugas</th>
                    @endif
                    <th scope="col" class="d-none d-md-table-cell">Tgl. kejadian</th>
                </tr>
            </x-slot:head>
            @forelse ($latest as $case)
                <tr>
                    <td class="text-nowrap">
                        <a href="{{ route('cases.show', $case) }}" class="case-number text-decoration-none">{{ $case->case_number }}</a>
                    </td>
                    <td>{{ $case->title }}</td>
                    <td class="text-nowrap">
                        <x-status-badge :status="$case->status" />
                        @if ($case->archive_status === 'diarsipkan')
                            <span class="badge-status badge-arsip">Diarsipkan</span>
                        @endif
                    </td>
                    @if ($isAdmin)
                        <td class="d-none d-md-table-cell">{{ $case->officer?->name ?? 'Belum ditugaskan' }}</td>
                    @endif
                    <td class="d-none d-md-table-cell text-nowrap tabular-nums">{{ $case->incident_date->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isAdmin ? 5 : 4 }}" class="empty-state">
                        <i class="bi bi-inbox" aria-hidden="true"></i>
                        {{ $isAdmin ? 'Belum ada kasus. Tambahkan kasus dari menu Daftar kasus.' : 'Belum ada kasus yang ditugaskan kepada Anda.' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </x-card>
</div>
@endsection

@if ($hasData)
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            // Data dari server (direktif json Blade meng-escape karakter berbahaya untuk konteks script)
            const byYear = @json($stats['by_year']);
            const byCategory = @json($stats['by_category']);

            // Tahun tanpa kasus tetap digambar sebagai 0 supaya jarak antar tahun benar
            const known = Object.keys(byYear).map(Number);
            const first = Math.min(...known);
            const years = Array.from({ length: Math.max(...known) - first + 1 }, (_, i) => first + i);

            if (matchMedia('(prefers-reduced-motion: reduce)').matches) Chart.defaults.animation = false;
            let charts = [];

            // Warna dan font dibaca ulang dari token CSS setiap kali tema berganti, lalu grafik dibuat ulang
            function render() {
                charts.forEach((c) => c.destroy());
                const css = getComputedStyle(document.documentElement);
                const token = (name) => css.getPropertyValue(name).trim();

                Chart.defaults.font.family = token('--font-sans');
                Chart.defaults.color = token('--muted');
                Chart.defaults.borderColor = token('--border');

                const tooltip = {
                    backgroundColor: token('--surface'), borderColor: token('--accent'), borderWidth: 1,
                    titleColor: token('--text'), bodyColor: token('--text'),
                    titleFont: { size: 14 }, bodyFont: { size: 14 }, padding: 12, cornerRadius: 10, displayColors: false,
                };
                const rgb = token('--accent-rgb');

                charts = [
                    new Chart(document.getElementById('chartTahun'), {
                        type: 'line',
                        data: {
                            labels: years,
                            datasets: [{
                                data: years.map((y) => byYear[y] ?? 0),
                                cubicInterpolationMode: 'monotone', // halus, tetapi tidak pernah turun di bawah nol
                                borderColor: token('--accent'), borderWidth: 2.5,
                                fill: 'origin',
                                backgroundColor: ({ chart: { ctx, chartArea } }) => {
                                    if (!chartArea) return 'transparent'; // ukuran grafik belum dihitung
                                    const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                                    gradient.addColorStop(0, `rgba(${rgb}, .5)`);
                                    gradient.addColorStop(1, `rgba(${rgb}, .02)`);
                                    return gradient;
                                },
                                pointRadius: ({ raw }) => (raw > 0 ? 3 : 0),
                                pointBackgroundColor: token('--accent'),
                                pointHoverRadius: 6, pointHoverBorderWidth: 2, pointHoverBorderColor: token('--surface'),
                            }],
                        },
                        options: {
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { display: false },
                                tooltip: { ...tooltip, callbacks: { title: ([item]) => 'Tahun ' + item.label, label: (item) => item.raw + ' kasus' } },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16 } },
                                y: { min: 0, grace: '10%', ticks: { precision: 0 }, border: { display: false } },
                            },
                        },
                    }),
                    // Warna kategori mengikuti urutan konstanta (tetap per kategori, tidak berubah walau datanya 0)
                    new Chart(document.getElementById('chartKategori'), {
                        type: 'doughnut',
                        data: {
                            labels: Object.keys(byCategory),
                            datasets: [{
                                data: Object.values(byCategory),
                                backgroundColor: Object.keys(byCategory).map((_, i) => token('--chart-' + (i + 1))),
                                borderWidth: 0, spacing: 3, borderRadius: 4, hoverOffset: 6,
                            }],
                        },
                        options: {
                            maintainAspectRatio: false, cutout: '72%', layout: { padding: 6 },
                            plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: { label: (item) => item.raw + ' kasus' } } },
                        },
                    }),
                ];
            }

            document.fonts.ready.then(render); // tunggu font agar label sumbu tidak terpotong
            new MutationObserver(render).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
        })();
    </script>
    @endpush
@endif
