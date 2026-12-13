{{-- Tombol di bagian bawah form, selalu di kanan dengan urutan Batal lalu Simpan. --}}
{{-- Contoh: <x-form-actions :cancel-url="route('categories.index')" /> atau submit-label="Simpan pembelian" --}}
{{-- delete-form: id form hapus (x-delete-form) di luar form ini. Tombol Hapus tampil di kiri, khusus form ubah. --}}
@props(['cancelUrl', 'submitLabel' => 'Simpan', 'deleteForm' => null])

<div {{ $attributes->merge(['class' => 'form-actions']) }}>
    @if ($deleteForm)
        {{-- form="..." = tombol ini mengirim form hapus, bukan form ubah tempat tombol ini berada --}}
        <button type="submit" form="{{ $deleteForm }}" class="btn btn-outline-danger me-auto" data-loading-text="Menghapus...">
            <i class="bi bi-trash me-1"></i>Hapus
        </button>
    @endif
    <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Batal</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg me-1"></i>{{ $submitLabel }}
    </button>
</div>
