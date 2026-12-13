{{-- Kartu filter untuk halaman daftar & laporan, isinya lewat slot --}}
{{-- Contoh: <x-filter-bar :action="route('sales.index')"> ...isian... </x-filter-bar> --}}
{{-- reset-url default = action. Slot "after" untuk tombol PDF --}}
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
