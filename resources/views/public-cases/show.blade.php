@extends('layouts.public')

@section('title', "{$case->case_number} - Arsip publik CasesDex")

@section('page')
    <a href="{{ route('public-cases.index') }}" class="d-inline-flex align-items-center gap-1 text-decoration-none small mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Arsip publik
    </a>

    <p class="case-number fs-5 mb-1">{{ $case->case_number }}</p>
    <h1 class="h3 fw-bold mb-2">{{ $case->title }}</h1>
    <p class="mb-4"><x-status-badge :status="$case->status" /> <x-not-final :status="$case->status" /></p>

    <div class="row g-3">
        <div class="col-lg-5">
            <x-card title="Info kasus" class="h-100">
                <dl class="detail-list">
                    <dt>Kategori</dt><dd>{{ $case->category }}</dd>
                    <dt>Tanggal kejadian</dt><dd>{{ $case->incident_date->format('d/m/Y') }}</dd>
                    <dt>Mulai investigasi</dt><dd>{{ $case->investigation_start_date->format('d/m/Y') }}</dd>
                    <dt>Tanggal selesai</dt><dd>{{ $case->completed_date?->format('d/m/Y') ?? ($case->status === 'selesai' ? 'Belum diverifikasi' : '-') }}</dd>
                </dl>
                <p class="text-pre-line mt-3 mb-0">{{ $case->description ?: 'Belum diverifikasi' }}</p>
            </x-card>
        </div>
        <div class="col-lg-7">
            <x-card title="Uraian" class="h-100">
                @foreach (['summary' => 'Ringkasan', 'suspected_motive' => 'Dugaan motif', 'investigators' => 'Penyidik menurut sumber'] as $field => $label)
                    <h3 class="h6 fw-semibold">{{ $label }}</h3>
                    <p class="text-pre-line">{{ $case->$field ?: 'Belum diverifikasi' }}</p>
                @endforeach
            </x-card>
        </div>
    </div>

    <x-card title="Pihak terkait" :body="false" class="mt-3">
        <x-table caption="Pihak terkait. Status hukum bukan kesimpulan dari CasesDex.">
            <x-slot:head>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Status hukum</th>
                    <th scope="col">Keterkaitan dengan kasus</th>
                </tr>
            </x-slot:head>
            @forelse ($case->suspects as $suspect)
                <tr>
                    <td class="fw-medium text-break">{{ $suspect->publicName() }}</td>
                    <td class="text-nowrap"><x-legal-status :status="$suspect->legal_status" /></td>
                    <td class="text-pre-line small">{{ $suspect->relation_description ?: 'Belum diverifikasi' }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="empty-state"><i class="bi bi-people" aria-hidden="true"></i> Belum diverifikasi</td></tr>
            @endforelse
        </x-table>
    </x-card>

    <x-card title="Barang bukti" class="mt-3">
        <h3 class="h6 fw-semibold">Menurut sumber</h3>
        <p class="text-pre-line {{ $case->evidence->isEmpty() ? 'mb-0' : '' }}">{{ $case->evidence_notes ?: 'Belum diverifikasi' }}</p>

        @if ($case->evidence->isNotEmpty())
            <x-table caption="Barang bukti yang tercatat">
                <x-slot:head>
                    <tr>
                        <th scope="col">Nama bukti</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Keterangan</th>
                    </tr>
                </x-slot:head>
                @foreach ($case->evidence as $item)
                    <tr>
                        <td class="fw-medium text-break">{{ $item->name }}</td>
                        <td>{{ App\Models\Evidence::TYPES[$item->type] ?? $item->type }}</td>
                        <td class="text-pre-line small">{{ $item->description ?: 'Belum diverifikasi' }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>

    <x-card title="Kronologi" class="mt-3">
        @if ($case->timelineEvents->isEmpty())
            <p class="mb-0">Belum diverifikasi</p>
        @else
            <ol class="timeline">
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

    <x-card title="Sumber" class="mt-3">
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
@endsection
