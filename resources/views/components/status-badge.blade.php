{{-- Satu komponen untuk semua badge status. Warna dan teks diambil dari peta di bawah. --}}
{{-- Contoh: <x-status-badge status="Menipis" />, <x-status-badge :status="$opname->status" />, <x-status-badge status="cash" /> --}}
{{-- label: teks pengganti kalau perlu, misalnya <x-status-badge status="in" label="Masuk" /> --}}
@props(['status', 'label' => null])

@php
    // kunci (huruf kecil) => [warna Bootstrap, teks]
    $map = [
        // Status stok
        'aman' => ['success', 'Aman'],
        'menipis' => ['warning', 'Menipis'],
        'habis' => ['danger', 'Habis'],
        // Stock opname
        'draft' => ['warning', 'Draft'],
        'final' => ['success', 'Final'],
        // Mode stok minimum
        'manual' => ['secondary', 'Manual'],
        'auto' => ['primary', 'Otomatis'],
        // Metode bayar
        'cash' => ['success', 'Tunai'],
        'qris' => ['primary', 'QRIS'],
        'card' => ['info', 'Kartu'],
        // Pengguna
        'active' => ['success', 'Aktif'],
        'inactive' => ['secondary', 'Nonaktif'],
        'master' => ['primary', 'Master'],
        'admin' => ['secondary', 'Admin'],
        // Arah mutasi stok dan penyesuaian
        'in' => ['success', 'Masuk'],
        'out' => ['danger', 'Keluar'],
        // Tipe pergerakan di kartu stok
        'purchase' => ['success', 'Pembelian'],
        'sale' => ['primary', 'Penjualan'],
        'adjustment' => ['warning', 'Penyesuaian'],
        'opname' => ['info', 'Stock Opname'],
        'void' => ['danger', 'Pembatalan'],
        // Notifikasi
        'unread' => ['primary', 'Belum dibaca'],
        'read' => ['secondary', 'Dibaca'],
    ];

    [$color, $text] = $map[strtolower((string) $status)] ?? ['secondary', $status];
@endphp

<span {{ $attributes->merge(['class' => "badge status-badge bg-{$color}-subtle text-{$color}-emphasis"]) }}>{{ $label ?? $text }}</span>
