<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | MOMOD</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    {{-- ?v= berubah setiap kali app.css diubah, jadi browser tidak memakai versi lama dari cache --}}
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    // Daftar menu sidebar: [label, ikon Bootstrap Icons, alamat URL, alamat lain yang ikut membuat menu aktif]
    $menu = [
        'Utama' => [
            ['Dashboard', 'bi-grid', 'dashboard', []],
        ],
        'Data Master' => [
            // Kelola Satuan (/units) dibuka dari halaman Barang, jadi menu ini ikut aktif
            ['Barang', 'bi-box-seam', 'items', ['units']],
            ['Kategori', 'bi-tags', 'categories', []],
            ['Supplier', 'bi-truck', 'suppliers', []],
        ],
        'Penjualan' => [
            ['Penjualan (POS)', 'bi-cart3', 'pos', []],
            ['Riwayat Penjualan', 'bi-receipt', 'sales', []],
        ],
        'Pembelian' => [
            ['Pembelian', 'bi-bag', 'purchases', []],
        ],
        'Stok' => [
            ['Stok Barang', 'bi-boxes', 'stocks', []],
            ['Kartu Stok', 'bi-journal-text', 'stock-cards', []],
            // Kelola Alasan (/adjustment-reasons) dibuka dari halaman Penyesuaian Stok, jadi menu ini ikut aktif
            ['Penyesuaian Stok', 'bi-sliders', 'adjustments', ['adjustment-reasons']],
            ['Stock Opname', 'bi-clipboard-check', 'opnames', []],
        ],
        // Master dan admin. Isi halaman laporan menyesuaikan role (lihat ReportController).
        'Laporan' => [
            ['Laporan', 'bi-bar-chart-line', 'reports', []],
        ],
    ];

    // Menu khusus master (pemilik toko)
    if (auth()->check() && auth()->user()->isMaster()) {
        $menu['Pengaturan'] = [
            ['Pengguna', 'bi-people', 'users', []],
            ['Identitas Toko', 'bi-shop', 'store-settings', []],
        ];
    }
@endphp

<div class="app">
    {{-- Sidebar: tetap di kiri pada laptop, jadi menu geser (offcanvas) pada HP --}}
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar">
        <div class="sidebar-inner">
            <div class="sidebar-brand">
                <span class="brand-mark">M</span>
                <div>
                    <div class="brand-name">MOMOD</div>
                    {{-- Nama toko dari Pengaturan > Identitas Toko --}}
                    <div class="brand-sub">{{ \App\Models\StoreSetting::current()->name }}</div>
                </div>
                <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
            </div>

            <nav class="sidebar-nav">
                @foreach ($menu as $group => $links)
                    <div class="nav-group">{{ $group }}</div>
                    @foreach ($links as $link)
                        @php
                            [$label, $icon, $path, $alsoActive] = $link;

                            // Aktif kalau URL sekarang diawali alamat menu ini, atau salah satu alamat tambahannya
                            $isActive = request()->is($path, $path . '/*');
                            foreach ($alsoActive as $other) {
                                if (request()->is($other, $other . '/*')) {
                                    $isActive = true;
                                }
                            }
                        @endphp
                        <a href="{{ url($path) }}" class="nav-link {{ $isActive ? 'active' : '' }}">
                            <i class="bi {{ $icon }}"></i>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                @endforeach
            </nav>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" class="btn-icon d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Buka menu">
                <i class="bi bi-list"></i>
            </button>
            <span class="topbar-brand d-lg-none">MOMOD</span>

            <div class="topbar-date d-none d-md-block">
                {{ now()->locale('id')->translatedFormat('l, j F Y') }}
            </div>

            <div class="topbar-actions">
                {{-- Lonceng notifikasi dari Dev B, otomatis tampil kalau file-nya sudah ada --}}
                @includeIf('notifications._bell')

                @auth
                    <div class="dropdown">
                        <button type="button" class="user-btn" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="d-none d-sm-block text-start">
                                <span class="user-name">{{ auth()->user()->name }}</span>
                                <span class="user-role">{{ auth()->user()->isMaster() ? 'Master' : 'Admin' }}</span>
                            </span>
                            <i class="bi bi-chevron-down user-caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <form method="POST" action="{{ url('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endauth
            </div>
        </header>

        <main class="content">
            <x-alert />
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
