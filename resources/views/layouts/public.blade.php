{{-- Layout halaman publik (tanpa login). Halaman mengisi @section('title') dan @section('page'). --}}
@extends('layouts.guest')

@section('content')
<a href="#konten" class="skip-link">Lewati ke konten</a>

<header class="public-header">
    <nav class="container d-flex align-items-center justify-content-between gap-3" aria-label="Menu utama">
        <a href="{{ route('home') }}" class="landing-brand"><x-logo height="44" /> CasesDex</a>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-ghost btn-theme-icon" data-theme-toggle aria-pressed="false" aria-label="Mode gelap">
                <i class="bi bi-moon-stars theme-when-light" aria-hidden="true"></i><i class="bi bi-sun theme-when-dark" aria-hidden="true"></i>
            </button>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">Dashboard</a>
            @endauth
        </div>
    </nav>
</header>

<main id="konten" class="container py-4" tabindex="-1">
    @yield('page')
</main>

<footer class="border-top py-4 text-center text-muted small">
    <p class="mb-0">Dirangkum dari sumber publik, bukan kesimpulan hukum dari CasesDex.</p>
    @guest
        <a href="{{ route('login') }}" class="staff-login">Masuk petugas</a>
    @endguest
</footer>
@endsection
