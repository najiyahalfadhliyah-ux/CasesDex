{{-- Landing page publik. Semua angka, grafik, dan kartu berasal dari CaseRecord::publiclyVisible() (PublicCaseController@home). --}}
@php($total = $stats['summary']['total'])

@extends('layouts.guest')

@section('title', 'CasesDex - Arsip kasus publik')

@section('content')
<a href="#konten" class="skip-link">Lewati ke konten</a>

{{-- Hero selalu gelap, jadi token di dalamnya memakai tema gelap di kedua mode --}}
<div class="hero" data-bs-theme="dark">
    <canvas class="hero-grid" aria-hidden="true"></canvas>
    <header class="navbar navbar-expand-lg">
        <nav class="container" aria-label="Menu utama">
            <a href="{{ route('home') }}" class="landing-brand">
                <img src="{{ asset('images/logo-simbol-gelap.png') }}" alt="" height="44"> CasesDex
            </a>
            <div class="d-flex align-items-center gap-2 order-lg-2 ms-auto ms-lg-0">
                <button type="button" class="btn btn-ghost btn-theme-icon" data-theme-toggle aria-pressed="false" aria-label="Mode gelap">
                    <i class="bi bi-moon-stars theme-when-light" aria-hidden="true"></i><i class="bi bi-sun theme-when-dark" aria-hidden="true"></i>
                </button>
                <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                <button type="button" class="btn btn-ghost d-lg-none" data-bs-toggle="collapse" data-bs-target="#menuPublik" aria-controls="menuPublik" aria-expanded="false" aria-label="Buka menu">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>
            </div>
            <div class="collapse navbar-collapse justify-content-center" id="menuPublik">
                <ul class="navbar-nav landing-nav">
                    <li><a class="nav-link" href="{{ route('home') }}" aria-current="page">Beranda</a></li>
                    <li><a class="nav-link" href="{{ route('public-cases.index') }}">Arsip publik</a></li>
                    <li><a class="nav-link" href="#statistik">Statistik</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <div class="container hero-body">
        <div class="row align-items-center gy-5">
            <div class="col-lg-7">
                <h1>Arsip kasus publik yang bisa ditelusuri</h1>
                <p class="lead">Cari kasus berdasarkan judul atau nomor, lalu baca kronologi, status penanganan, dan sumbernya. Tanpa perlu akun.</p>

                <form action="{{ route('public-cases.index') }}" method="GET" role="search" class="hero-search">
                    <label for="q" class="form-label">Cari kasus publik</label>
                    <div class="d-flex flex-wrap gap-2">
                        <div class="case-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" id="q" name="q" class="form-control" maxlength="100" placeholder="Judul atau nomor kasus">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Cari kasus</button>
                    </div>
                </form>

                <a href="{{ route('public-cases.index') }}" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-folder2-open" aria-hidden="true"></i> Lihat arsip publik
                </a>
            </div>

            <div class="col-lg-5">
                {{-- Map arsip: diklik terbuka, tiap berkas adalah tautan ke kategorinya --}}
                <div class="folder" style="--n: {{ count($stats['by_category']) }}">
                    <div class="folder-floor"></div>
                    <div class="folder-tilt">
                        <div class="folder-back"></div>
                        <div class="folder-side folder-side-left"></div>
                        <div class="folder-side folder-side-right"></div>
                        <div class="folder-bottom"></div>
                        {{-- Hiasan: contoh lembar berkas bercap, bukan data kasus --}}
                        <div class="folder-papers" aria-hidden="true">
                            <div><span class="stamp">SELESAI</span></div>
                            <div><span class="stamp">DALAM PENANGANAN</span></div>
                            <div><span class="stamp">SELESAI</span></div>
                        </div>
                        <ul class="folder-sheets" id="berkasKategori" inert>
                            @foreach ($stats['by_category'] as $category => $count)
                                <li style="--i: {{ $loop->remaining }}">
                                    <a href="{{ route('public-cases.index', ['category' => $category]) }}">
                                        <span>{{ $category }}</span> <span class="tabular-nums">{{ $count }} kasus</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="folder-cover">
                            <i></i><i></i><i></i>{{-- tebal tutup depan --}}
                            <button type="button" class="folder-front" aria-expanded="false" aria-controls="berkasKategori">
                                {{-- Logo 3D: lapisan <i> = tebal heksagon, lalu logo asli, lalu kilau --}}
                                <span class="logo-3d" aria-hidden="true">
                                    <span class="logo-3d-body">
                                        @for ($layer = 7; $layer >= 1; $layer--)
                                            <i style="--z: {{ $layer }}"></i>
                                        @endfor
                                        <img src="{{ asset('images/logo-simbol-terang.png') }}" alt="" width="493" height="554">
                                        <span class="logo-3d-shine"></span>
                                    </span>
                                </span>
                                <span class="folder-title">Arsip kasus publik</span>
                                <span class="folder-hint">Buka map untuk memilih kategori</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<main id="konten" tabindex="-1">
    <section class="container" aria-label="Ringkasan arsip publik">
        <dl class="landing-stats">
            @foreach ([
                ['folder2-open', $total, 'Total kasus publik'],
                ['check2-circle', $stats['summary']['selesai'], 'Selesai'],
                ['clock', $stats['summary']['dalam_penanganan'], 'Dalam penanganan'],
                ['tags', count($stats['by_category']), 'Kategori'],
            ] as [$icon, $value, $label])
                <div>
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                    <dt>{{ $label }}</dt>
                    <dd>{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="container landing-section" id="statistik" aria-labelledby="judulStatistik">
        <h2 id="judulStatistik">Statistik kasus publik</h2>
        @if ($total)
            <div class="row g-4">
                <div class="col-lg-5">
                    <x-card title="Kasus per kategori" class="h-100">
                        <div class="chart-box"><canvas id="chartKategori" role="img" aria-label="Grafik batang jumlah kasus per kategori"></canvas></div>
                        <details class="chart-data">
                            <summary>Lihat angka per kategori</summary>
                            <x-stat-table :rows="$stats['by_category']" label="Kategori" caption="Kasus publik per kategori" />
                        </details>
                    </x-card>
                </div>
                <div class="col-lg-7">
                    <x-card title="Kasus per tahun kejadian" class="h-100">
                        <div class="chart-box"><canvas id="chartTahun" role="img" aria-label="Grafik batang jumlah kasus per tahun kejadian"></canvas></div>
                        <details class="chart-data">
                            <summary>Lihat angka per tahun</summary>
                            <x-stat-table :rows="$stats['by_year']" label="Tahun" caption="Kasus publik per tahun kejadian" />
                        </details>
                    </x-card>
                </div>
            </div>
        @else
            <div class="card empty-state"><i class="bi bi-bar-chart" aria-hidden="true"></i>Statistik muncul setelah ada kasus yang terbuka untuk publik.</div>
        @endif
    </section>

    <section class="container landing-section" aria-labelledby="judulTerbaru">
        <div class="page-header">
            <h2 id="judulTerbaru" class="mb-0">Kasus terbaru diperbarui</h2>
            <a href="{{ route('public-cases.index') }}" class="btn btn-secondary">Lihat semua kasus</a>
        </div>
        <div class="row g-4">
            @forelse ($recent as $case)
                <div class="col-md-6 col-lg-4">
                    <article class="case-file">
                        <p class="case-file-tab">{{ $case->category }}</p>
                        <div class="case-file-body">
                            <p class="case-number small mb-2">{{ $case->case_number }}</p>
                            <h3><a href="{{ route('public-cases.show', $case->case_number) }}" class="stretched-link">{{ $case->title }}</a></h3>
                            <p class="small text-muted mb-3">Diperbarui {{ $case->updated_at->locale('id')->translatedFormat('j F Y') }}</p>
                            <div class="case-file-status">
                                <span class="stamp stamp-{{ $case->status }}">{{ \App\Models\CaseRecord::STATUSES[$case->status] ?? $case->status }}</span>
                                <x-not-final :status="$case->status" class="text-wrap" />
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12"><div class="card empty-state"><i class="bi bi-inbox" aria-hidden="true"></i>Belum ada kasus yang terbuka untuk publik.</div></div>
            @endforelse
        </div>
    </section>

    <section class="container landing-section" aria-labelledby="judulCara">
        <div class="how-it-works" data-bs-theme="dark">
            <h2 id="judulCara">Cara kasus masuk ke arsip publik</h2>
            <ol>
                <li><h3>Kasus dicatat</h3><p>Kasus baru disimpan di sistem dan belum bisa dilihat publik.</p></li>
                <li><h3>Terbuka setelah 6 bulan</h3><p>Lebih dari 6 bulan sejak investigasi dimulai, kasus tampil di arsip publik.</p></li>
                <li><h3>Diperbarui sampai selesai</h3><p>Petugas terus memperbarui kasus yang belum selesai, dan statusnya ikut berubah di sini.</p></li>
            </ol>
        </div>
    </section>
</main>

<footer class="landing-footer">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <a href="{{ route('home') }}" class="landing-brand"><x-logo height="44" /> CasesDex</a>
            <nav class="d-flex flex-wrap gap-4" aria-label="Menu kaki halaman">
                <a href="{{ route('public-cases.index') }}">Arsip publik</a>
                <a href="#statistik">Statistik</a>
                <a href="{{ route('login') }}">Masuk</a>
            </nav>
        </div>
        <p class="small text-muted mb-0">&copy; {{ date('Y') }} CasesDex, proyek RPL. Dirangkum dari sumber publik, bukan kesimpulan hukum dari CasesDex.</p>
    </div>
</footer>
@endsection

@push('scripts')
<script>
    (function () {
        const folder = document.querySelector('.folder');
        const front = folder.querySelector('.folder-front');
        const hint = folder.querySelector('.folder-hint');
        front.addEventListener('click', function () {
            const open = folder.classList.toggle('is-open');
            front.setAttribute('aria-expanded', open);
            folder.querySelector('.folder-sheets').inert = !open; // tertutup: berkas tidak ikut urutan Tab
            hint.textContent = open ? 'Tutup map' : 'Buka map untuk memilih kategori';
        });
    })();

    // Map miring dan kotak latar bereaksi pada kursor atau sentuhan. Diam jika prefers-reduced-motion.
    (function () {
        const CELL = 32, RADIUS = 130; // CELL sama dengan background-size .hero
        const hero = document.querySelector('.hero');
        const folder = hero.querySelector('.folder');
        const canvas = hero.querySelector('.hero-grid');
        const ctx = canvas.getContext('2d');
        const reduced = matchMedia('(prefers-reduced-motion: reduce)');
        const now = { mx: 0, my: 0 }, goal = { mx: 0, my: 0 };
        const cells = new Map(); // "kolom,baris" => kekuatan 0..1, hanya kotak yang sedang menyala
        let pointer = null, frame = 0, visible = true;

        function drawGrid() {
            // Kotak di sekitar kursor didaftarkan, lalu semua kotak mengejar kekuatan tujuannya
            if (pointer) {
                for (let c = Math.floor((pointer.x - RADIUS) / CELL); c <= (pointer.x + RADIUS) / CELL; c++) {
                    for (let r = Math.floor((pointer.y - RADIUS) / CELL); r <= (pointer.y + RADIUS) / CELL; r++) {
                        const key = c + ',' + r;
                        if (!cells.has(key)) cells.set(key, 0);
                    }
                }
            }
            const css = getComputedStyle(hero);
            const lift = css.getPropertyValue('--grid-lift'), glow = css.getPropertyValue('--accent-rgb');
            let moving = false;
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            // Yang paling terangkat digambar terakhir supaya berada di atas tetangganya
            for (const [key, value] of [...cells].sort((a, b) => a[1] - b[1])) {
                const [c, r] = key.split(',').map(Number);
                const x = (c + .5) * CELL, y = (r + .5) * CELL;
                const near = pointer ? Math.max(0, 1 - Math.hypot(x - pointer.x, y - pointer.y) / RADIUS) : 0;
                const v = value + (near - value) * (near > value ? .2 : .05); // cepat menyala, pelan padam
                if (Math.abs(near - v) > .004) moving = true;
                if (near === 0 && v < .01) { cells.delete(key); continue; }
                cells.set(key, v);

                const size = CELL * (1 + v * .3), left = x - size / 2, top = y - size / 2 - v * 9;
                ctx.fillStyle = `rgba(0, 16, 24, ${v * .28})`; // bayangan tertinggal di bawah kotak
                ctx.fillRect(left + v * 3, top + v * 14, size, size);
                ctx.globalAlpha = Math.min(1, v * 1.6);
                ctx.fillStyle = lift;
                ctx.fillRect(left, top, size, size);
                ctx.globalAlpha = 1;
                ctx.strokeStyle = `rgba(${glow}, ${v * .6})`;
                ctx.strokeRect(left, top, size, size);
            }
            return moving;
        }

        function step() {
            let moving = drawGrid();
            for (const key in now) {
                const gap = goal[key] - now[key];
                const near = Math.abs(gap) < .001;
                now[key] = near ? goal[key] : now[key] + gap * .12;
                moving ||= !near;
                folder.style.setProperty('--' + key, now[key]);
            }
            frame = moving && visible ? requestAnimationFrame(step) : 0; // berhenti saat tenang atau hero di luar layar
        }
        const start = () => { if (visible) frame ||= requestAnimationFrame(step); };

        function aim(e) {
            if (reduced.matches) return;
            const h = hero.getBoundingClientRect();
            const f = folder.getBoundingClientRect();
            const dx = (e.clientX - f.left - f.width / 2) / (f.width * .75);
            const dy = (e.clientY - f.top - f.height / 2) / (f.height * .75);
            const length = Math.max(1, Math.hypot(dx, dy)); // kemiringan total tetap terbatas
            goal.mx = dx / length;
            goal.my = dy / length;
            pointer = { x: e.clientX - h.left, y: e.clientY - h.top };
            start();
        }
        function release() {
            pointer = null;
            goal.mx = goal.my = 0;
            start();
        }
        hero.addEventListener('pointerdown', aim); // sentuhan di HP
        hero.addEventListener('pointermove', aim);
        hero.addEventListener('pointerleave', release);
        hero.addEventListener('pointercancel', release); // jari mulai menggulir halaman

        new ResizeObserver(function () {
            const ratio = Math.min(devicePixelRatio, 2);
            canvas.width = hero.clientWidth * ratio;
            canvas.height = hero.clientHeight * ratio;
            ctx.scale(ratio, ratio);
            start();
        }).observe(hero);
        new IntersectionObserver(function ([entry]) {
            visible = entry.isIntersecting;
            start();
        }).observe(hero);
    })();
</script>
@if ($total)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const byCategory = @json($stats['by_category']);
        const byYear = @json($stats['by_year']);

        // Tahun tanpa kasus tetap diberi tempat (0) supaya jarak antartahun di sumbu x jujur
        const known = Object.keys(byYear).map(Number);
        const years = [];
        for (let y = Math.min(...known); y <= Math.max(...known); y++) years.push(y);

        Chart.defaults.animation = false; // tanpa animasi: grafik dibuat ulang setiap ganti tema
        let charts = [];

        // Warna dibaca ulang dari token CSS setiap kali tema berganti
        function render() {
            charts.forEach((c) => c.destroy());
            const css = getComputedStyle(document.documentElement);
            const token = (name) => css.getPropertyValue(name).trim();
            Chart.defaults.font.family = token('--font-sans');
            Chart.defaults.color = token('--muted');

            const make = (id, labels, data, indexAxis) => {
                const valueAxis = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: token('--border') } };
                const labelAxis = { grid: { display: false }, ticks: { maxRotation: 0 } };
                return new Chart(document.getElementById(id), {
                    type: 'bar',
                    data: { labels, datasets: [{ label: 'Jumlah kasus', data, backgroundColor: token('--accent'), borderRadius: 4, maxBarThickness: 32 }] },
                    options: {
                        indexAxis,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', axis: indexAxis, intersect: false },
                        plugins: { legend: { display: false } },
                        scales: indexAxis === 'y' ? { x: valueAxis, y: labelAxis } : { x: labelAxis, y: valueAxis },
                    },
                });
            };

            charts = [
                make('chartKategori', Object.keys(byCategory), Object.values(byCategory), 'y'),
                make('chartTahun', years, years.map((y) => byYear[y] ?? 0), 'x'),
            ];
        }

        document.fonts.ready.then(render); // tunggu font agar label sumbu tidak terpotong
        new MutationObserver(render).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
    })();
</script>
@endif
@endpush
