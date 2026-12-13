{{-- Tombol Nonaktifkan / Aktifkan dengan modal konfirmasi. Mengirim PATCH ke route <resource>.toggle-active. --}}
{{-- Di tabel (ikon kecil, di slot x-row-actions): <x-toggle-active-button :action="route('categories.toggle-active', $category)" :active="$category->is_active" :name="$category->name" /> --}}
{{-- Di judul halaman detail: tambahkan :small="false" supaya ukurannya sama dengan tombol Kembali dan Ubah. --}}
@props(['action', 'active', 'name' => 'data ini', 'small' => true])

@php
    $title = $active ? 'Nonaktifkan' : 'Aktifkan';
    $message = $active
        ? "Nonaktifkan {$name}? Data ini tidak akan muncul lagi di pilihan transaksi, tapi tetap ada di laporan dan riwayat."
        : "Aktifkan lagi {$name}? Data ini akan muncul kembali di pilihan transaksi.";
@endphp

<form method="POST" action="{{ $action }}" class="d-inline" data-confirm="{{ $message }}" data-confirm-title="{{ $title }}" data-confirm-button="{{ $title }}" data-confirm-variant="primary">
    @csrf
    @method('PATCH')
    <button type="submit" data-loading-text="Menyimpan..."
            class="btn btn-outline-secondary {{ $small ? 'btn-sm btn-icon-sm' : '' }}"
            @if ($small) data-bs-toggle="tooltip" title="{{ $title }}" aria-label="{{ $title }}" @endif>
        <i class="bi {{ $active ? 'bi-toggle-off' : 'bi-toggle-on' }}"></i>
        @unless ($small)
            <span class="ms-1">{{ $title }}</span>
        @endunless
    </button>
</form>
