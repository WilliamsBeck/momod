{{-- Pengganti tombol Hapus atau Refund kalau dokumen sudah terkunci (BR-19). --}}
{{-- Contoh: <x-locked-badge :text="'Terkunci (opname ' . $lockedUntil->format('d/m/Y') . ')'" /> --}}
@props(['text'])

<span class="badge text-bg-secondary d-inline-flex align-items-center px-2 py-2">
    <i class="bi bi-lock-fill me-1"></i>{{ $text }}
</span>
