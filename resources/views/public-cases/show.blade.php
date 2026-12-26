@extends('layouts.public')

@section('title', "{$case->case_number} - Arsip publik CasesDex")

@php
    // Uraian kasus nyata berisi baris "Label: isi" -> jadi daftar info. Baris lain tetap dibaca sebagai uraian.
    [$facts, $prose] = collect(explode("\n", (string) $case->description))->filter()
        ->partition(fn ($line) => preg_match('/^(Kategori asal|Negara|Putusan|Verifikasi|Catatan): /', $line));
    [$notes, $facts] = $facts->partition(fn ($line) => str_starts_with($line, 'Catatan: '));
@endphp

@section('page')
<div class="public-case-page">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('public-cases.index') }}">Arsip publik</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $case->case_number }}</li>
        </ol>
    </nav>

    <header class="public-case-header">
        <div>
            <p class="case-number mb-1">{{ $case->case_number }}</p>
            <h1>{{ $case->title }}</h1>
            <x-not-final :status="$case->status" />
        </div>
        <span class="stamp stamp-{{ $case->status }}">{{ App\Models\CaseRecord::STATUSES[$case->status] ?? $case->status }}</span>
    </header>

    <div class="public-case">
        <x-card title="Info kasus">
            <dl class="info-grid">
                <div><dt>Kategori</dt><dd>{{ $case->category }}</dd></div>
                <div><dt>Tanggal kejadian</dt><dd>{{ $case->incident_date->format('d/m/Y') }}</dd></div>
                <div><dt>Mulai investigasi</dt><dd>{{ $case->investigation_start_date->format('d/m/Y') }}</dd></div>
                <div><dt>Tanggal selesai</dt><dd>{{ $case->completed_date?->format('d/m/Y') ?? ($case->status === 'selesai' ? 'Belum diverifikasi' : '-') }}</dd></div>
                @foreach ($facts as $line)
                    @php([$label, $value] = explode(': ', $line, 2))
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
            @foreach ($notes as $line)
                <p class="info-note"><i class="bi bi-info-circle" aria-hidden="true"></i>{{ $line }}</p>
            @endforeach
        </x-card>

        <x-card title="Pihak terkait">
            <p class="small text-muted">Status hukum bukan kesimpulan dari CasesDex.</p>
            <ul class="item-grid">
                @forelse ($case->suspects as $suspect)
                    <li>
                        <h3 class="text-break">{{ $suspect->publicName() }}</h3>
                        <x-legal-status :status="$suspect->legal_status" />
                        <p class="text-pre-line">{{ $suspect->relation_description ?: 'Belum diverifikasi' }}</p>
                    </li>
                @empty
                    <li>Belum diverifikasi</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Barang bukti">
            <h3 class="h6 fw-semibold">Menurut sumber</h3>
            <p class="text-pre-line reading">{{ $case->evidence_notes ?: 'Belum diverifikasi' }}</p>
            @if ($case->evidence->isNotEmpty())
                <ul class="item-grid mt-3">
                    @foreach ($case->evidence as $item)
                        <li>
                            <h3 class="text-break">{{ $item->name }}</h3>
                            <span class="badge-legal"><i class="bi bi-box-seam" aria-hidden="true"></i>{{ App\Models\Evidence::TYPES[$item->type] ?? $item->type }}</span>
                            <p class="text-pre-line">{{ $item->description ?: 'Belum diverifikasi' }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card title="Kronologi">
            @if ($case->timelineEvents->isEmpty())
                <p class="mb-0">Belum diverifikasi</p>
            @else
                <ol class="timeline reading">
                    @foreach ($case->timelineEvents as $event)
                        <li class="timeline-item">
                            <time class="timeline-time" datetime="{{ $event->event_time->format('Y-m-d') }}">{{ $event->event_time->format('d/m/Y') }}</time>
                            <div class="timeline-body">
                                <h3 class="text-break">{{ $event->title }}</h3>
                                <p class="text-pre-line text-break mb-0">{{ $event->description }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-card>

        <x-card title="Kisah lengkap">
            <div class="reading reading-long">
                @if ($prose->isNotEmpty())
                    <p class="text-pre-line">{{ $prose->implode("\n") }}</p>
                @endif
                @foreach (['summary' => 'Ringkasan', 'suspected_motive' => 'Dugaan motif', 'investigators' => 'Penyidik menurut sumber'] as $field => $label)
                    <h3>{{ $label }}</h3>
                    <p class="text-pre-line">{{ $case->$field ?: 'Belum diverifikasi' }}</p>
                @endforeach
            </div>
        </x-card>

        <x-card title="Sumber">
            @if ($case->sources)
                <ul class="mb-0">
                    @foreach (explode("\n", $case->sources) as $url)
                        <li class="text-break">
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $url }}<span class="visually-hidden"> (buka di tab baru)</span></a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mb-0">Belum diverifikasi</p>
            @endif
        </x-card>
    </div>
</div>
@endsection
