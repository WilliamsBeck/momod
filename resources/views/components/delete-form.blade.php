{{-- Form hapus tanpa tombol, taruh SETELAH form ubah (form tidak boleh nested) --}}
{{-- tombolnya di x-form-actions (prop delete-form = id form ini) --}}
{{-- Contoh: <x-delete-form id="delete-form" :action="route('categories.destroy', $category)" message="Hapus kategori ini?" /> --}}
@props(['id' => 'delete-form', 'action', 'message' => 'Hapus data ini?'])

<form id="{{ $id }}" method="POST" action="{{ $action }}" class="d-none"
      data-confirm="{{ $message }}" data-confirm-title="Hapus data" data-confirm-button="Hapus">
    @csrf
    @method('DELETE')
</form>
