{{-- Label + nilai di halaman detail (di dalam .info-grid) --}}
{{-- Contoh: <x-info-item label="Supplier">{{ $purchase->supplier->name }}</x-info-item> --}}
{{-- wide: satu baris penuh (catatan, alamat) --}}
@props(['label', 'wide' => false])

<div class="info-item {{ $wide ? 'info-item-wide' : '' }}">
    <div class="info-label">{{ $label }}</div>
    <div class="info-value">{{ trim($slot) === '' ? '-' : $slot }}</div>
</div>
