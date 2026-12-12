{{-- Kartu filter seragam untuk halaman daftar dan laporan. Isinya (slot) kolom-kolom isian. --}}
{{-- Setiap kolom: <div class="col-sm-6 col-lg-3"><label class="form-label">...</label><input class="form-control form-control-sm"></div> --}}
{{-- Contoh: <x-filter-bar :action="route('sales.index')"> ...isian... </x-filter-bar> --}}
{{-- reset-url: alamat tanpa query (bawaan = action). Laporan yang punya tombol Excel/PDF bisa menambah slot "after". --}}
@props(['action', 'resetUrl' => null])

<div class="card filter-bar">
    <div class="card-body">
        <form method="GET" action="{{ $action }}" class="row g-2 align-items-end">
            {{ $slot }}
            <div class="col-auto ms-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-funnel me-1"></i>Terapkan
                </button>
                <a href="{{ $resetUrl ?? $action }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
        {{ $after ?? '' }}
    </div>
</div>
