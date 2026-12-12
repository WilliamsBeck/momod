{{-- Satu pasangan label dan nilai di kartu informasi halaman detail. Dipakai di dalam <div class="info-grid">. --}}
{{-- Contoh: <x-info-item label="Supplier">{{ $purchase->supplier->name }}</x-info-item> --}}
{{-- wide: memakai satu baris penuh (untuk catatan atau alamat) --}}
@props(['label', 'wide' => false])

<div class="info-item {{ $wide ? 'info-item-wide' : '' }}">
    <div class="info-label">{{ $label }}</div>
    <div class="info-value">{{ trim($slot) === '' ? '-' : $slot }}</div>
</div>
