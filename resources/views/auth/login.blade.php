<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | MOMOD</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
</head>
<body class="login-page">
    {{-- Halaman login berdiri sendiri, tanpa layouts.app, supaya tidak ada sidebar --}}
    @php($store = \App\Models\StoreSetting::current())
    <main class="login-split">
        {{-- Panel kiri biru: nama toko dari Pengaturan > Identitas Toko --}}
        <section class="login-hero">
            <div class="login-brand">
                <span class="brand-mark is-light">M</span>
                <div class="brand-name">MOMOD</div>
            </div>
            <div>
                <div class="brand-sub">{{ $store->name }}</div>
                <h2 class="login-hero-title">Kelola stok dan penjualan toko dalam satu tempat.</h2>
                <p class="login-hero-text">Catat pembelian, layani kasir, dan pantau stok menipis setiap hari.</p>
            </div>
            <div class="login-hero-foot">{{ $store->address ?: 'Sistem inventaris dan kasir toko bangunan' }}</div>
        </section>

        {{-- Panel kanan: form login --}}
        <section class="login-panel">
            <div class="login-form">
                <h1 class="login-title">Masuk</h1>
                <p class="text-muted small mb-4">Gunakan akun yang diberikan pemilik toko.</p>

                <form method="POST" action="{{ route('login') }}" id="login-form">
                    @csrf
                    <x-input name="username" label="Username" type="text" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" />
                    <x-input name="password" label="Password" type="password" required autocomplete="current-password" />

                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script>
        // Tombol dikunci saat form dikirim supaya tidak terkirim dua kali
        document.getElementById('login-form').addEventListener('submit', function () {
            const button = this.querySelector('button[type="submit"]');
            setTimeout(function () {
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Masuk...';
            }, 0);
        });
    </script>
</body>
</html>
