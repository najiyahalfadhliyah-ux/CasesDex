{{-- Modal Bootstrap bergaya CasesDex. Judul berid "{id}-title"; slot footer opsional.
     Buka dengan tombol: <button type="button" data-bs-toggle="modal" data-bs-target="#filter-modal">
     Contoh: <x-modal id="filter-modal" title="Filter kasus">...isi...<x-slot:footer>...tombol...</x-slot:footer></x-modal> --}}
@props(['id', 'title'])

<div {{ $attributes->class(['modal', 'fade']) }} id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="{{ $id }}-title">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">{{ $slot }}</div>
            @isset($footer)
                <div class="modal-footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
