{{-- Penanda kasus yang belum selesai di halaman publik. Contoh: <x-not-final :status="$case->status" /> --}}
@props(['status'])

@if ($status !== 'selesai')
    <span {{ $attributes->class(['badge-status', 'badge-ditangguhkan']) }}><i class="bi bi-exclamation-circle" aria-hidden="true"></i>Dugaan, belum ada putusan final</span>
@endif
