{{-- Contoh: <x-page-header title="Kategori" subtitle="Kelompok barang" :create-url="route('categories.create')" /> --}}
@props(['title', 'subtitle' => null, 'createUrl' => null, 'createLabel' => 'Tambah'])

<div class="page-header">
    <div>
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="page-actions">
        {{ $slot }}
        @if ($createUrl)
            <a href="{{ $createUrl }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ $createLabel }}
            </a>
        @endif
    </div>
</div>
