{{-- Tombol hapus dengan modal konfirmasi (x-confirm-modal). --}}
{{-- Di tabel (ikon kecil): <x-delete-button :action="route('categories.destroy', $category)" label="" /> --}}
{{-- Di judul halaman, sejajar tombol Kembali: <x-delete-button ... :small="false" /> --}}
@props(['action', 'label' => 'Hapus', 'small' => true, 'message' => 'Hapus data ini?'])

<form method="POST" action="{{ $action }}" class="d-inline" data-confirm="{{ $message }}" data-confirm-title="Hapus data" data-confirm-button="Hapus">
    @csrf
    @method('DELETE')
    <button type="submit" data-loading-text="Menghapus..." class="btn {{ $small ? 'btn-sm' : '' }} btn-outline-danger {{ $label ? '' : 'btn-icon-sm' }}"
            @unless ($label) data-bs-toggle="tooltip" title="Hapus" aria-label="Hapus" @endunless>
        <i class="bi bi-trash"></i>
        @if ($label)
            <span class="ms-1">{{ $label }}</span>
        @endif
    </button>
</form>
