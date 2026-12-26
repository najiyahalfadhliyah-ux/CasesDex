{{-- Layout halaman publik (tanpa login). Halaman mengisi @section('title') dan @section('page'). --}}
@extends('layouts.guest')

@section('content')
<a href="#konten" class="skip-link">Lewati ke konten</a>

<header class="border-bottom">
    <nav class="container d-flex align-items-center justify-content-between gap-3 py-3" aria-label="Menu utama">
        <a href="{{ route('home') }}" class="fw-bold d-flex align-items-center gap-2 text-decoration-none">
            <i class="bi bi-archive-fill" aria-hidden="true"></i> CasesDex
        </a>
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm px-3">Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm px-3">Masuk</a>
        @endauth
    </nav>
</header>

<main id="konten" class="container py-4" tabindex="-1">
    @yield('page')
</main>

<footer class="border-top py-4 text-center text-muted small">
    Dirangkum dari sumber publik, bukan kesimpulan hukum dari CasesDex.
</footer>
@endsection
