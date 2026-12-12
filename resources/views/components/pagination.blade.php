{{-- Bagian bawah kartu tabel: info jumlah data dan tombol halaman. --}}
{{-- Contoh: <x-pagination :paginator="$items" /> --}}
@props(['paginator'])

@if ($paginator->total() > 0)
    <div class="card-footer table-footer">
        <div class="text-muted small">
            Menampilkan {{ $paginator->firstItem() }} sampai {{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </div>
        @if ($paginator->hasPages())
            {{ $paginator->onEachSide(1)->links('pagination::bootstrap-4') }}
        @endif
    </div>
@endif
