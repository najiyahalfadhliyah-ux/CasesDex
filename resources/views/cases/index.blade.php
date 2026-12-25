@extends('layouts.app')

@section('title', 'Kasus - CasesDex')
@section('heading', 'Kasus')

@use('App\Models\CaseRecord')
@use('App\Models\Evidence')
@use('Illuminate\Support\Arr')
@php
    $isAdmin = auth()->user()->role === 'admin';
    // Filter aktif untuk keadaan "Hasil pencarian". archive_status=aktif adalah bawaan, jadi tidak dihitung.
    $active = Arr::where($filters, fn ($v, $k) => filled($v) && ! ($k === 'archive_status' && $v === 'aktif'));
    $filterCount = count(Arr::except($active, 'q'));
    $chipLabel = fn ($k, $v) => match ($k) {
        'q' => "Kata kunci: “{$v}”",
        'category' => "Kategori: {$v}",
        'year' => "Tahun: {$v}",
        'status' => 'Status: '.(CaseRecord::STATUSES[$v] ?? $v),
        'archive_status' => 'Arsip: '.($v === 'semua' ? 'Aktif dan diarsipkan' : (CaseRecord::ARCHIVE_STATUSES[$v] ?? $v)),
        'evidence_type' => 'Bukti: '.(Evidence::TYPES[$v] ?? $v),
        default => $v,
    };
    $columns = $isAdmin ? 7 : 6;
@endphp

@section('page')
    <div class="page-header">
        <div>
            <h1 class="h3 mb-1">Daftar kasus</h1>
            <p class="text-muted mb-0">{{ $isAdmin ? 'Semua kasus yang tercatat.' : 'Kasus yang ditugaskan kepada Anda.' }}</p>
        </div>
        @can('create', CaseRecord::class)
            <x-button icon="folder-plus" :href="route('cases.create')">Tambah kasus</x-button>
        @endcan
    </div>

    <x-flash />

    {{-- Satu form GET: kata kunci di bilah atas, filter lain di modal. Nama parameter tetap sama. --}}
    <form method="GET" action="{{ route('cases.index') }}" role="search" id="case-search">
        <div class="case-toolbar">
            <div class="case-search">
                <label for="q" class="visually-hidden">Kata kunci</label>
                <i class="bi bi-search" aria-hidden="true"></i>
                <input id="q" name="q" type="search" value="{{ old('q', $filters['q'] ?? null) }}" maxlength="100"
                       class="form-control @error('q') is-invalid @enderror" placeholder="Cari nomor kasus, judul, nama bukti, atau berkas"
                       aria-describedby="q-desc">
                <span id="q-desc" class="visually-hidden">Nomor kasus, judul kasus, nama bukti, atau nama berkas.</span>
            </div>
            <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#filter-modal">
                <i class="bi bi-sliders" aria-hidden="true"></i> Filter
                @if ($filterCount)
                    <span class="filter-count">{{ $filterCount }}<span class="visually-hidden"> filter aktif</span></span>
                @endif
            </button>
            <x-button icon="search">Cari</x-button>
        </div>
        @error('q')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

        <x-modal id="filter-modal" title="Saring kasus">
            <div class="row gx-3">
                <div class="col-sm-6">
                    <x-select name="category" label="Kategori" :options="array_combine(CaseRecord::CATEGORIES, CaseRecord::CATEGORIES)"
                              :value="$filters['category'] ?? null" placeholder="Semua kategori" />
                </div>
                <div class="col-sm-6">
                    <x-field name="year" label="Tahun kejadian" type="number" :value="$filters['year'] ?? null" min="2000" max="2100" inputmode="numeric" />
                </div>
                <div class="col-sm-6">
                    <x-select name="status" label="Status penanganan" :options="CaseRecord::STATUSES"
                              :value="$filters['status'] ?? null" placeholder="Semua status" />
                </div>
                <div class="col-sm-6">
                    <x-select name="archive_status" label="Status arsip" :options="CaseRecord::ARCHIVE_STATUSES + ['semua' => 'Aktif dan diarsipkan']"
                              :value="$filters['archive_status'] ?? 'aktif'" />
                </div>
                <div class="col-sm-6">
                    <x-select name="evidence_type" label="Jenis barang bukti" :options="Evidence::TYPES"
                              :value="$filters['evidence_type'] ?? null" placeholder="Semua jenis" />
                </div>
            </div>
            <x-slot:footer>
                <x-button icon="check2">Terapkan filter</x-button>
                <a href="{{ route('cases.index', Arr::only($filters, 'q')) }}" class="btn btn-ghost">Hapus filter</a>
            </x-slot:footer>
        </x-modal>
    </form>

    {{-- Keadaan "Hasil pencarian": ringkasan filter, tiap chip bisa dihapus sendiri --}}
    @if ($active)
        <div class="filter-summary" aria-label="Filter aktif">
            <p class="mb-0 fw-semibold" role="status">{{ $cases->total() }} kasus ditemukan</p>
            <ul class="filter-chips">
                @foreach ($active as $key => $value)
                    <li>
                        <a href="{{ route('cases.index', Arr::except($filters, $key)) }}" class="filter-chip">
                            {{ $chipLabel($key, $value) }}
                            <i class="bi bi-x" aria-hidden="true"></i><span class="visually-hidden">, hapus filter ini</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('cases.index') }}" class="btn btn-sm btn-ghost ms-auto"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Atur ulang</a>
        </div>
    @endif

    <x-card :body="false">
        <x-slot:actions>
            <h2 class="card-title">{{ $active ? 'Hasil pencarian' : 'Semua kasus' }}</h2>
            <span class="small text-muted"><i class="bi bi-sort-down" aria-hidden="true"></i> Urutan: nomor kasus terbaru</span>
        </x-slot:actions>
        <x-table caption="Daftar kasus" class="table-stack">
            <x-slot:head>
                <tr>
                    <th scope="col">No. kasus</th>
                    <th scope="col">Judul</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Status</th>
                    {{-- Petugas hanya melihat kasusnya sendiri, jadi kolom ini khusus admin --}}
                    @if ($isAdmin)
                        <th scope="col" class="d-none d-md-table-cell">Petugas</th>
                    @endif
                    <th scope="col">Tgl. kejadian</th>
                    <th scope="col"><span class="visually-hidden">Aksi</span></th>
                </tr>
            </x-slot:head>
            @forelse ($cases as $case)
                <tr>
                    <td data-label="No. kasus" class="text-nowrap">
                        <a href="{{ route('cases.show', $case) }}" class="case-number text-decoration-none">{{ $case->case_number }}</a>
                    </td>
                    <td data-label="Judul">{{ $case->title }}</td>
                    <td data-label="Kategori">{{ $case->category }}</td>
                    <td data-label="Status">
                        <span class="d-inline-flex flex-wrap gap-1">
                            <x-status-badge :status="$case->status" />
                            @if ($case->archive_status === 'diarsipkan')
                                <span class="badge-status badge-arsip">Diarsipkan</span>
                            @endif
                        </span>
                    </td>
                    @if ($isAdmin)
                        <td data-label="Petugas">{{ $case->officer?->name ?? 'Belum ditugaskan' }}</td>
                    @endif
                    <td data-label="Tgl. kejadian" class="text-nowrap tabular-nums">{{ $case->incident_date->format('d/m/Y') }}</td>
                    <td class="row-actions">
                        <x-button variant="secondary" size="sm" icon="eye" :href="route('cases.show', $case)">Detail</x-button>
                        @can('update', $case)
                            <x-button variant="ghost" size="sm" icon="pencil" :href="route('cases.edit', $case)">Ubah</x-button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr class="row-empty">
                    <td colspan="{{ $columns }}" class="empty-state">
                        @if ($active)
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <strong class="d-block text-body mb-1">Tidak ada kasus yang cocok</strong>
                            Ubah kata kunci atau hapus sebagian filter.
                            <div class="mt-3"><x-button variant="secondary" size="sm" icon="arrow-counterclockwise" :href="route('cases.index')">Atur ulang pencarian</x-button></div>
                        @elseif (auth()->user()->can('create', CaseRecord::class))
                            <i class="bi bi-folder-plus" aria-hidden="true"></i>
                            <strong class="d-block text-body mb-1">Belum ada kasus</strong>
                            Kasus yang dicatat akan tampil di sini.
                            <div class="mt-3"><x-button size="sm" icon="plus-lg" :href="route('cases.create')">Tambah kasus pertama</x-button></div>
                        @else
                            <i class="bi bi-inbox" aria-hidden="true"></i>
                            <strong class="d-block text-body mb-1">Belum ada kasus</strong>
                            Belum ada kasus aktif yang ditugaskan kepada Anda.
                        @endif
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

{{-- Ada error validasi filter (mis. tahun di luar rentang): buka modal lagi agar pesannya terlihat --}}
@if ($errors->hasAny(['category', 'year', 'status', 'archive_status', 'evidence_type']))
    @push('scripts')
    <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('filter-modal')).show());</script>
    @endpush
@endif
