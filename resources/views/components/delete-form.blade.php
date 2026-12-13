{{-- Form hapus tanpa tombol, ditaruh SETELAH form ubah (form tidak boleh bersarang). --}}
{{-- Tombolnya ada di x-form-actions lewat prop delete-form yang berisi id form ini. --}}
{{-- Contoh: <x-delete-form id="delete-form" :action="route('categories.destroy', $category)" message="Hapus kategori ini?" /> --}}
@props(['id' => 'delete-form', 'action', 'message' => 'Hapus data ini?'])

<form id="{{ $id }}" method="POST" action="{{ $action }}" class="d-none"
      data-confirm="{{ $message }}" data-confirm-title="Hapus data" data-confirm-button="Hapus">
    @csrf
    @method('DELETE')
</form>
