{{-- Kalau data kosong / hasil filter tidak ada --}}
{{-- Di dalam tabel: <x-empty-state :colspan="5" message="Belum ada kategori." /> --}}
{{-- Dengan tombol: <x-empty-state :colspan="5" message="..." :action-url="route('categories.create')" action-label="Tambah kategori" /> --}}
@props(['message', 'icon' => 'inbox', 'colspan' => null, 'actionUrl' => null, 'actionLabel' => null])

@php
    // ada filter aktif: pakai ikon search
    $filtered = collect(request()->except('page'))->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();
@endphp

@if ($colspan)
    <tr>
        <td colspan="{{ $colspan }}" class="p-0">
@endif
            <div class="empty-state">
                <i class="bi bi-{{ $filtered && $icon === 'inbox' ? 'search' : $icon }}"></i>
                <p>{{ $message }}</p>
                @if ($actionUrl)
                    <a href="{{ $actionUrl }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>{{ $actionLabel }}
                    </a>
                @endif
            </div>
@if ($colspan)
        </td>
    </tr>
@endif
