@extends('layouts.public')

@section('title', 'Arsip publik - CasesDex')

@use('App\Models\CaseRecord')
@use('Illuminate\Support\Arr')
@php
    $active = Arr::except($filters, 'per_page');
    $filterCount = count(Arr::except($active, 'q'));
    $chipLabel = fn ($k, $v) => match ($k) {
        'q' => "Kata kunci: “{$v}”",
        'category' => "Kategori: {$v}",
        'year' => "Tahun: {$v}",
        'status' => 'Status: '.CaseRecord::STATUSES[$v],
    };
@endphp

@section('page')
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
            @if ($active)
                <li class="breadcrumb-item"><a href="{{ route('public-cases.index') }}">Arsip publik</a></li>
                <li class="breadcrumb-item active" aria-current="page">Hasil pencarian</li>
            @else
                <li class="breadcrumb-item active" aria-current="page">Arsip publik</li>
            @endif
        </ol>
    </nav>

    <h1 class="h3 mb-1">Arsip publik</h1>
    <p class="text-muted mb-4">Kasus yang sudah lebih dari 6 bulan sejak mulai investigasi. Hanya untuk dibaca.</p>

    <form method="GET" action="{{ route('public-cases.index') }}" role="search" id="case-search">
        <div class="case-toolbar">
            <div class="case-search">
                <label for="q" class="visually-hidden">Cari judul atau nomor kasus</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-control" placeholder="Cari judul atau nomor kasus">
                <button type="submit" aria-label="Cari"><i class="bi bi-search" aria-hidden="true"></i></button>
            </div>
            <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#filter-modal">
                <i class="bi bi-sliders" aria-hidden="true"></i> Filter
                @if ($filterCount)
                    <span class="filter-count">{{ $filterCount }}<span class="visually-hidden"> filter aktif</span></span>
                @endif
            </button>
        </div>

        <x-modal id="filter-modal" title="Saring kasus publik">
            <x-select name="category" label="Kategori" :options="array_combine(CaseRecord::CATEGORIES, CaseRecord::CATEGORIES)"
                      :value="$filters['category'] ?? null" placeholder="Semua kategori" />
            <x-select name="year" label="Tahun kejadian" :options="$years->combine($years)->all()"
                      :value="$filters['year'] ?? null" placeholder="Semua tahun" />
            <x-select name="status" label="Status penanganan" :options="CaseRecord::STATUSES"
                      :value="$filters['status'] ?? null" placeholder="Semua status" />
            <x-slot:footer>
                <x-button icon="check2">Terapkan filter</x-button>
                <a href="{{ route('public-cases.index', Arr::only($filters, ['q', 'per_page'])) }}" class="btn btn-ghost">Hapus filter</a>
            </x-slot:footer>
        </x-modal>
    </form>

    @if ($active)
        <div class="filter-summary" aria-label="Filter aktif">
            <p class="mb-0 fw-semibold" role="status">{{ $cases->total() }} kasus ditemukan</p>
            <ul class="filter-chips">
                @foreach ($active as $key => $value)
                    <li>
                        <a href="{{ route('public-cases.index', Arr::except($filters, $key)) }}" class="filter-chip">
                            {{ $chipLabel($key, $value) }}
                            <i class="bi bi-x" aria-hidden="true"></i><span class="visually-hidden">, hapus filter ini</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('public-cases.index', Arr::only($filters, 'per_page')) }}" class="btn btn-sm btn-ghost ms-auto"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Atur ulang</a>
        </div>
    @endif

    <x-table caption="Daftar kasus publik" class="case-table">
        <x-slot:head>
            <tr>
                <th scope="col">No. kasus</th>
                <th scope="col">Judul</th>
                <th scope="col">Kategori</th>
                <th scope="col">Tahun</th>
                <th scope="col">Negara</th>
                <th scope="col">Status</th>
                <th scope="col">Pembaruan terakhir</th>
            </tr>
        </x-slot:head>
        @forelse ($cases as $case)
            <tr>
                <td data-label="No. kasus" class="text-nowrap">
                    <a href="{{ route('public-cases.show', $case->case_number) }}" class="case-number text-decoration-none">{{ $case->case_number }}</a>
                </td>
                <td data-label="Judul">{{ $case->title }}</td>
                <td data-label="Kategori">{{ $case->category }}</td>
                <td data-label="Tahun" class="tabular-nums">{{ $case->incident_date->format('Y') }}</td>
                <td data-label="Negara">{{ $case->country() }}</td>
                <td data-label="Status">
                    <div class="case-status">
                        <span class="stamp stamp-{{ $case->status }}">{{ CaseRecord::STATUSES[$case->status] ?? $case->status }}</span>
                        <x-not-final :status="$case->status" class="text-wrap" />
                    </div>
                </td>
                <td data-label="Pembaruan" class="text-nowrap tabular-nums">{{ $case->updated_at->format('d/m/Y') }}</td>
            </tr>
        @empty
            <tr class="row-empty">
                <td colspan="7" class="empty-state">
                    <i class="bi bi-{{ $active ? 'search' : 'inbox' }}" aria-hidden="true"></i>
                    {{ $active ? 'Tidak ada kasus publik yang cocok. Coba kata kunci lain atau hapus filter.' : 'Belum ada kasus yang bisa ditampilkan untuk publik.' }}
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('partials.case-table-footer')
@endsection
