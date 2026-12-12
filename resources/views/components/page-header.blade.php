{{-- Judul halaman. Breadcrumb dan tombol aksi (slot) opsional. --}}
{{-- Contoh: <x-page-header title="Kategori" subtitle="Kelompok barang" :create-url="route('categories.create')" /> --}}
{{-- Breadcrumb: :breadcrumb="['Kategori' => route('categories.index'), 'Tambah' => null]" (null = halaman ini) --}}
@props(['title', 'subtitle' => null, 'breadcrumb' => [], 'createUrl' => null, 'createLabel' => 'Tambah'])

<div class="page-header">
    <div class="page-heading">
        @if ($breadcrumb)
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    @foreach ($breadcrumb as $label => $url)
                        @if ($url)
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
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
