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
    // Menu sidebar. Satu menu: [label, ikon, alamat URL, alamat lain yang ikut membuat menu aktif]
    // Grup (dropdown): ['group' => judul, 'icon' => ikon, 'links' => daftar menu]
    $isMaster = auth()->check() && auth()->user()->isMaster();

    $menu = [
        ['Dashboard', 'bi-grid', 'dashboard', []],
        ['group' => 'Data Master', 'icon' => 'bi-database', 'links' => [
            // Kelola Satuan (/units) dibuka dari halaman Barang, jadi menu ini ikut aktif
            ['Barang', 'bi-box-seam', 'items', ['units']],
            ['Kategori', 'bi-tags', 'categories', []],
            ['Supplier', 'bi-truck', 'suppliers', []],
        ]],
        ['group' => 'Penjualan', 'icon' => 'bi-cart3', 'links' => [
            ['Penjualan (POS)', 'bi-cart3', 'pos', []],
            ['Riwayat Penjualan', 'bi-receipt', 'sales', []],
        ]],
        ['Pembelian', 'bi-bag', 'purchases', []],
        ['group' => 'Stok', 'icon' => 'bi-boxes', 'links' => [
            ['Stok Barang', 'bi-boxes', 'stocks', []],
            ['Kartu Stok', 'bi-journal-text', 'stock-cards', []],
            // Kelola Alasan (/adjustment-reasons) dibuka dari halaman Penyesuaian Stok, jadi menu ini ikut aktif
            ['Penyesuaian Stok', 'bi-sliders', 'adjustments', ['adjustment-reasons']],
            ['Stock Opname', 'bi-clipboard-check', 'opnames', []],
        ]],
        // Master dan admin. Isi halaman laporan menyesuaikan role (lihat ReportController).
        ['Laporan', 'bi-bar-chart-line', 'reports', []],
    ];

    // Menu khusus master (pemilik toko)
    if ($isMaster) {
        $menu[] = ['group' => 'Pengaturan', 'icon' => 'bi-gear', 'links' => [
            ['Pengguna', 'bi-people', 'users', []],
            ['Identitas Toko', 'bi-shop', 'store-settings', []],
        ]];
    }

    // Nama toko di bawah tulisan MOMOD (Pengaturan > Identitas Toko)
    $store = \App\Models\StoreSetting::current();

    // Aktif kalau URL sekarang diawali alamat menu ini atau salah satu alamat tambahannya
    $isActive = function (array $link) {
        [$label, $icon, $path, $alsoActive] = $link;

        foreach (array_merge([$path], $alsoActive) as $candidate) {
            if (request()->is($candidate) || request()->is($candidate . '/*')) {
                return true;
            }
        }

        return false;
    };
@endphp

<div class="app">
    {{-- Sidebar: tetap di kiri pada laptop, jadi menu geser (offcanvas) pada HP --}}
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar">
        <div class="sidebar-inner">
            <div class="sidebar-brand">
                <span class="brand-mark">M</span>
                <div>
                    <div class="brand-name">MOMOD</div>
                    <div class="brand-sub">{{ $store->name }}</div>
                </div>
                <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
            </div>

            <nav class="sidebar-nav">
                @foreach ($menu as $entry)
                    @if (isset($entry['group']))
                        @php
                            $groupId = 'nav-' . \Illuminate\Support\Str::slug($entry['group']);
                            $groupActive = collect($entry['links'])->contains(fn ($link) => $isActive($link));
                        @endphp
                        {{-- Grup dropdown. Yang berisi halaman aktif langsung terbuka (class show). --}}
                        <button type="button" class="nav-link nav-toggle {{ $groupActive ? 'has-active' : '' }}"
                                data-bs-toggle="collapse" data-bs-target="#{{ $groupId }}"
                                aria-expanded="{{ $groupActive ? 'true' : 'false' }}" aria-controls="{{ $groupId }}">
                            <i class="bi {{ $entry['icon'] }}"></i>
                            <span>{{ $entry['group'] }}</span>
                            <i class="bi bi-chevron-down nav-caret"></i>
                        </button>
                        <div class="collapse nav-collapse {{ $groupActive ? 'show' : '' }}" id="{{ $groupId }}" data-active="{{ $groupActive ? '1' : '0' }}">
                            <div class="nav-sub">
                                @foreach ($entry['links'] as $link)
                                    <a href="{{ url($link[2]) }}" class="nav-link {{ $isActive($link) ? 'active' : '' }}">{{ $link[0] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ url($entry[2]) }}" class="nav-link {{ $isActive($entry) ? 'active' : '' }}">
                            <i class="bi {{ $entry[1] }}"></i>
                            <span>{{ $entry[0] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>

        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" class="btn-icon d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Buka menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-title">@yield('title', 'MOMOD')</div>

            <div class="topbar-actions">
                {{-- Lonceng notifikasi stok menipis (resources/views/notifications/_bell.blade.php) --}}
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
                                    <button type="submit" class="dropdown-item text-danger" data-loading-text="Keluar...">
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

{{-- Modal konfirmasi untuk form dengan atribut data-confirm (misalnya tombol Hapus) --}}
<x-confirm-modal />

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ===== Sidebar: grup yang tidak berisi halaman aktif mengikuti status buka/tutup terakhir =====
    (function () {
        const key = 'momod-sidebar';
        let saved = {};
        try {
            saved = JSON.parse(localStorage.getItem(key)) || {};
        } catch (e) {
            saved = {};
        }

        document.querySelectorAll('.nav-collapse').forEach(function (group) {
            const toggle = document.querySelector('[data-bs-target="#' + group.id + '"]');

            if (group.dataset.active !== '1' && saved[group.id]) {
                group.classList.add('show');
                toggle.setAttribute('aria-expanded', 'true');
            }

            group.addEventListener('shown.bs.collapse', () => save(group.id, true));
            group.addEventListener('hidden.bs.collapse', () => save(group.id, false));
        });

        function save(id, open) {
            saved[id] = open;
            try {
                localStorage.setItem(key, JSON.stringify(saved));
            } catch (e) {
                // localStorage tidak tersedia (misalnya mode privat): tidak disimpan, tidak apa-apa
            }
        }
    })();

    // ===== Tooltip untuk tombol ikon (atribut data-bs-toggle="tooltip") =====
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

    // ===== Pesan sukses hilang sendiri (x-alert, atribut data-autohide dalam milidetik) =====
    document.querySelectorAll('.alert[data-autohide]').forEach(function (alert) {
        setTimeout(() => bootstrap.Alert.getOrCreateInstance(alert).close(), Number(alert.dataset.autohide));
    });

    // ===== Konfirmasi (x-confirm-modal) dan kunci tombol saat form dikirim =====
    (function () {
        const modalEl = document.getElementById('confirm-modal');
        const modal = new bootstrap.Modal(modalEl);
        const okButton = document.getElementById('confirm-modal-ok');
        let pendingForm = null;

        // Form dengan data-confirm: tahan dulu, tampilkan modal
        function askConfirm(form) {
            const variant = form.dataset.confirmVariant || 'danger';
            pendingForm = form;
            document.getElementById('confirm-modal-title').textContent = form.dataset.confirmTitle || 'Konfirmasi';
            document.getElementById('confirm-modal-message').textContent = form.dataset.confirm;
            modalEl.querySelector('.confirm-icon').className = 'confirm-icon mb-3 is-' + variant;
            okButton.className = 'btn btn-' + variant;
            okButton.textContent = form.dataset.confirmButton || 'Ya, lanjutkan';
            modal.show();
        }

        okButton.addEventListener('click', function () {
            modal.hide();
            pendingForm.dataset.confirmed = '1';
            pendingForm.requestSubmit();   // memicu event submit lagi, kali ini lolos konfirmasi
        });

        // Tombol submit dikunci dan diberi tulisan "Menyimpan..." supaya form tidak terkirim dua kali.
        // Pengecualian: form GET (filter) dan form dengan atribut data-no-lock.
        // form.elements juga berisi tombol di luar form yang memakai atribut form="id" (tombol Hapus di form ubah)
        function lockButtons(form) {
            Array.from(form.elements).filter((el) => el.tagName === 'BUTTON' && el.type === 'submit').forEach(function (button) {
                const text = button.dataset.loadingText || 'Menyimpan...';
                button.dataset.originalHtml = button.innerHTML;
                button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>'
                    + (button.textContent.trim() ? ' ' + text : '');
                button.disabled = true;
            });
        }

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (event.defaultPrevented) {
                return;
            }

            if (form.dataset.confirm && form.dataset.confirmed !== '1') {
                event.preventDefault();
                askConfirm(form);
                return;
            }
            delete form.dataset.confirmed;

            if (form.method.toLowerCase() !== 'post' || form.hasAttribute('data-no-lock') || form.target === '_blank') {
                return;
            }

            // Ditunda sebentar: kalau tombol langsung dikunci, nilai tombol tidak ikut terkirim
            setTimeout(() => lockButtons(form), 0);
        });

        // Kembali ke halaman ini lewat tombol Back browser: buka lagi tombol yang terkunci
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('button[data-original-html]').forEach(function (button) {
                button.innerHTML = button.dataset.originalHtml;
                button.disabled = false;
                delete button.dataset.originalHtml;
            });
        });
    })();
</script>
@stack('scripts')
</body>
</html>
