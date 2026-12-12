{{-- Pesan sukses hilang sendiri setelah 4 detik (data-autohide, script di layouts/app). Pesan error tetap sampai ditutup. --}}
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert" data-autohide="4000">
        <i class="bi bi-check-circle-fill"></i>
        <span>{{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span>{{ session('error') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif
