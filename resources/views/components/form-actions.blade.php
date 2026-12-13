{{-- Tombol bawah form: Batal, Simpan (kanan) --}}
{{-- Contoh: <x-form-actions :cancel-url="route('categories.index')" /> atau submit-label="Simpan pembelian" --}}
{{-- delete-form: id x-delete-form, tombol Hapus muncul di kiri (form edit saja) --}}
@props(['cancelUrl', 'submitLabel' => 'Simpan', 'deleteForm' => null])

<div {{ $attributes->merge(['class' => 'form-actions']) }}>
    @if ($deleteForm)
        {{-- form="..." biar tombol ini submit form hapus, bukan form edit --}}
        <button type="submit" form="{{ $deleteForm }}" class="btn btn-outline-danger me-auto" data-loading-text="Menghapus...">
            <i class="bi bi-trash me-1"></i>Hapus
        </button>
    @endif
    <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Batal</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg me-1"></i>{{ $submitLabel }}
    </button>
</div>
