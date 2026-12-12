{{-- Tombol di bagian bawah form, selalu di kanan dengan urutan Batal lalu Simpan. --}}
{{-- Contoh: <x-form-actions :cancel-url="route('categories.index')" /> atau submit-label="Simpan pembelian" --}}
@props(['cancelUrl', 'submitLabel' => 'Simpan'])

<div {{ $attributes->merge(['class' => 'form-actions']) }}>
    <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Batal</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg me-1"></i>{{ $submitLabel }}
    </button>
</div>
