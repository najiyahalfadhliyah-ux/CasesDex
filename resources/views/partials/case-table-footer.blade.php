{{-- Bagian bawah tabel .case-table: jumlah data, pilihan per halaman, pagination, dan skrip klik baris.
     Butuh $cases (paginator) dan form pencarian dengan id="case-search". Dipakai daftar kasus dan arsip publik. --}}
@use('App\Http\Requests\CaseSearchRequest')

@if ($cases->isNotEmpty())
    <div class="pagination-bar">
        <p class="small text-muted mb-0 me-auto tabular-nums">Menampilkan {{ $cases->firstItem() }}–{{ $cases->lastItem() }} dari {{ $cases->total() }} kasus</p>
        {{-- form="case-search": ikut dikirim bersama kata kunci dan filter yang sedang aktif --}}
        <label class="per-page">Tampilkan
            <select name="per_page" form="case-search" class="form-select">
                @foreach (CaseSearchRequest::PER_PAGE as $n)
                    <option value="{{ $n }}" @selected($cases->perPage() === $n)>{{ $n }}</option>
                @endforeach
            </select>
        </label>
        {{ $cases->onEachSide(1)->links('partials.pagination') }}
    </div>
@endif
@push('scripts')
<script>
    // Klik di mana saja pada baris = klik tautan nomor kasusnya. Enter sudah ditangani tautan itu sendiri.
    document.querySelector('.case-table tbody').addEventListener('click', (e) => {
        const link = e.target.closest('tr').querySelector('.case-number');
        if (!link || e.target.closest('a, button') || getSelection().toString()) return; // tombol aksi, atau sedang menyeleksi teks
        if (e.ctrlKey || e.metaKey) window.open(link.href, '_blank');
        else link.click();
    });
    document.querySelector('.per-page select')?.addEventListener('change', (e) => e.target.form.requestSubmit());
</script>
@endpush
