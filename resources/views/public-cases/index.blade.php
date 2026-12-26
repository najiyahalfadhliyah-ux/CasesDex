@extends('layouts.public')

@section('title', 'Arsip publik - CasesDex')

@section('page')
    <h1 class="h3 fw-bold mb-1">Arsip publik</h1>
    <p class="text-muted mb-4">Kasus yang sudah lebih dari 6 bulan sejak mulai investigasi. Hanya untuk dibaca.</p>

    <form method="GET" action="{{ route('public-cases.index') }}" role="search" class="case-toolbar">
        <div class="case-search">
            <label for="q" class="visually-hidden">Cari judul atau nomor kasus</label>
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-control" placeholder="Judul atau nomor kasus">
        </div>
        <div>
            <label for="category" class="visually-hidden">Kategori</label>
            <select id="category" name="category" class="form-select">
                <option value="">Semua kategori</option>
                @foreach (\App\Models\CaseRecord::CATEGORIES as $category)
                    <option @selected($category === ($filters['category'] ?? null))>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Cari kasus</button>
        @if ($filters)
            <a href="{{ route('public-cases.index') }}" class="btn btn-secondary">Hapus filter</a>
        @endif
    </form>

    <x-card :body="false">
        <x-table caption="Daftar kasus publik">
            <x-slot:head>
                <tr>
                    <th scope="col">No. kasus</th>
                    <th scope="col">Judul</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Tahun</th>
                    <th scope="col">Status</th>
                </tr>
            </x-slot:head>
            @forelse ($cases as $case)
                <tr>
                    <td class="text-nowrap">
                        <a href="{{ route('public-cases.show', $case->case_number) }}" class="case-number text-decoration-none">{{ $case->case_number }}</a>
                    </td>
                    <td>{{ $case->title }}</td>
                    <td>{{ $case->category }}</td>
                    <td class="tabular-nums">{{ $case->incident_date->format('Y') }}</td>
                    <td><x-status-badge :status="$case->status" /> <x-not-final :status="$case->status" /></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="empty-state">
                        <i class="bi bi-inbox" aria-hidden="true"></i>
                        {{ $filters ? 'Tidak ada kasus publik yang cocok. Coba kata kunci lain atau hapus filter.' : 'Belum ada kasus yang bisa ditampilkan untuk publik.' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </x-card>

    @if ($cases->hasPages())
        <div class="pagination-bar">
            <p class="small text-muted mb-0 tabular-nums">Menampilkan {{ $cases->firstItem() }}–{{ $cases->lastItem() }} dari {{ $cases->total() }} kasus</p>
            {{ $cases->onEachSide(1)->links('partials.pagination') }}
        </div>
    @endif
@endsection
