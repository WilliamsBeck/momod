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
<body>
    {{-- Halaman login berdiri sendiri, tanpa layouts.app, supaya tidak ada sidebar --}}
    <div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <div class="col-12 col-sm-9 col-md-6 col-lg-4">

            <div class="d-flex align-items-center justify-content-center gap-2 mb-4">
                <span class="brand-mark">M</span>
                <div>
                    <div class="brand-name">MOMOD</div>
                    <div class="brand-sub">{{ \App\Models\StoreSetting::current()->name }}</div>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h5 mb-1">Masuk</h1>
                    <p class="text-muted small mb-4">Gunakan akun yang diberikan pemilik toko.</p>

                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <x-input name="username" label="Username" type="text" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" />
                        <x-input name="password" label="Password" type="password" required autocomplete="current-password" />

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</body>
</html>
