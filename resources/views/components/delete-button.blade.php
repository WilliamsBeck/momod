{{-- Contoh: <x-delete-button :action="route('categories.destroy', $category)" /> --}}
@props(['action', 'label' => 'Hapus'])

<form method="POST" action="{{ $action }}" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger">
        <i class="bi bi-trash"></i>
        @if ($label)
            <span class="ms-1">{{ $label }}</span>
        @endif
    </button>
</form>
