{{-- Layout halaman setelah login (Figma: CasesDex / Dashboard). Memakai <head> dari layouts.guest.
     Halaman mengisi @section('title'), @section('heading') (lokasi di bilah atas) dan @section('page'). --}}
@extends('layouts.guest')

@php
    $isAdmin = auth()->user()->role === 'admin';
    // [route, pola route aktif, ikon, label, khusus admin]
    $menu = [
        ['dashboard', ['dashboard'], 'grid-1x2', 'Dashboard', false],
        ['cases.index', ['cases.*', 'evidence.*', 'suspects.*', 'timeline.*'], 'journal-text', 'Daftar kasus', false],
        ['archives.index', ['archives.*'], 'archive', 'Arsip kasus', false],
        ['reports.index', ['reports.*'], 'bar-chart', 'Statistik & laporan', false],
        ['audit-logs.index', ['audit-logs.*'], 'clock-history', 'Riwayat aktivitas', true],
        ['users.index', ['users.*'], 'people', 'Manajemen pengguna', true],
    ];
@endphp

@section('content')
<a href="#konten" class="skip-link">Lewati ke konten</a>

{{-- Dipasang sebelum sidebar digambar agar tidak berkedip saat pindah halaman --}}
<script>try { document.documentElement.toggleAttribute('data-sidebar-mini', localStorage.getItem('sidebar') === 'mini'); } catch (e) {}</script>

<div class="d-flex min-vh-100">
    {{-- Kolom ikon + panel nama menu. Bisa dilipat jadi ikon saja (html[data-sidebar-mini]).
         offcanvas-lg: menetap di layar besar, jadi menu geser di bawah 992px --}}
    <aside class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="offcanvas-header">
            <a href="{{ route('dashboard') }}" class="brand" id="sidebarLabel">
                {{-- Selalu versi gelap: kolom ikon gelap di kedua tema --}}
                <span class="nav-icon"><img src="{{ asset('images/logo-simbol-gelap.png') }}" alt="" height="40"></span>
                <span class="nav-label">
                    <span class="brand-name">CasesDex</span>
                    <span class="brand-sub">Arsip digital</span>
                </span>
            </a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
        </div>

        <div class="offcanvas-body">
            <nav class="nav flex-column" aria-label="Menu utama">
                @foreach ($menu as [$route, $patterns, $icon, $label, $adminOnly])
                    @continue($adminOnly && ! $isAdmin)
                    @php($active = request()->routeIs(...$patterns))
                    <a @class(['nav-link', 'active' => $active]) href="{{ route($route) }}" @if ($active) aria-current="page" @endif>
                        <i class="nav-icon bi bi-{{ $icon }}" aria-hidden="true"></i><span class="nav-label">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="sidebar-note">
                <p class="sidebar-note-title">Akses terkendali</p>
                <p class="mb-0">Data untuk demonstrasi. Hanya pengguna berwenang.</p>
            </div>

            <nav class="nav flex-column sidebar-footer" aria-label="Akun">
                <a @class(['nav-link', 'active' => request()->routeIs('account.*')]) href="{{ route('account.edit') }}"
                   @if (request()->routeIs('account.*')) aria-current="page" @endif>
                    <i class="nav-icon bi bi-gear" aria-hidden="true"></i><span class="nav-label">Pengaturan akun</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="nav-link w-100">
                        <i class="nav-icon bi bi-box-arrow-right" aria-hidden="true"></i><span class="nav-label">Keluar</span>
                    </button>
                </form>
            </nav>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-navbar">
            <button class="btn btn-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <button class="btn btn-secondary d-none d-lg-inline-flex" type="button" data-sidebar-toggle aria-controls="sidebar" aria-expanded="true" aria-label="Panel nama menu">
                <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
            </button>

            <div class="app-location">
                <p class="page-heading">@yield('heading')</p>
                <p class="app-date d-none d-sm-block">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
            </div>

            <button type="button" class="btn btn-theme" data-theme-toggle aria-pressed="false" aria-label="Mode gelap">
                <i class="bi bi-moon-stars" aria-hidden="true"></i><span class="d-none d-md-inline">Mode gelap</span>
            </button>

            <span class="role-chip d-none d-sm-inline-flex">Peran: <strong class="text-capitalize">{{ auth()->user()->role }}</strong></span>

            <div class="app-user d-none d-md-block">
                <p class="app-user-name">{{ auth()->user()->name }}</p>
                <p class="app-user-sub">Sesi terautentikasi</p>
            </div>
        </header>

        <main id="konten" class="app-content" tabindex="-1">
            @yield('page')
        </main>

        <footer class="app-footer no-print">
            <span>CasesDex · Sistem arsip kasus & barang bukti</span>
            <span>Internal · Akses sesuai kewenangan</span>
        </footer>
    </div>
</div>

<x-confirm-modal />
@endsection

@push('scripts')
<script>
    // Lipat / buka panel nama menu; pilihan disimpan di browser. Tooltip hanya muncul saat dilipat.
    (function () {
        const root = document.documentElement;
        const toggle = document.querySelector('[data-sidebar-toggle]');
        const isMini = () => root.hasAttribute('data-sidebar-mini');
        const sync = () => toggle.setAttribute('aria-expanded', !isMini());
        sync();
        toggle.addEventListener('click', () => {
            root.toggleAttribute('data-sidebar-mini');
            try { localStorage.setItem('sidebar', isMini() ? 'mini' : 'penuh'); } catch (e) {}
            sync();
        });

        const desktop = matchMedia('(min-width: 992px)');
        document.querySelectorAll('.sidebar .nav-link').forEach((link) => new bootstrap.Tooltip(link, {
            placement: 'right',
            title: () => (isMini() && desktop.matches ? link.querySelector('.nav-label').textContent : ''),
        }));
    })();
</script>
@endpush
