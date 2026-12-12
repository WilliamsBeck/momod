{{-- Pengganti tombol Hapus atau Refund kalau dokumen sudah terkunci (BR-19). --}}
{{-- Contoh: <x-locked-badge :text="'Terkunci (opname ' . $lockedUntil->format('d/m/Y') . ')'" /> --}}
@props(['text'])

<span class="locked-badge">
    <i class="bi bi-lock-fill me-1"></i>{{ $text }}
</span>
