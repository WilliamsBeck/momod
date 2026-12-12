{{-- Tombol aksi di kolom paling kanan tabel, urutannya selalu: (tombol tambahan), Lihat, Ubah, Hapus. --}}
{{-- Contoh: <x-row-actions :show="route('items.show', $item)" :edit="route('items.edit', $item)" :delete="route('items.destroy', $item)" /> --}}
{{-- Tombol tambahan (misalnya Cetak struk) ditulis di slot, memakai class "btn btn-sm btn-outline-secondary btn-icon-sm". --}}
@props(['show' => null, 'edit' => null, 'delete' => null, 'deleteMessage' => 'Hapus data ini?'])

<div class="row-actions">
    {{ $slot }}
    @if ($show)
        <a href="{{ $show }}" class="btn btn-sm btn-outline-secondary btn-icon-sm" data-bs-toggle="tooltip" title="Lihat" aria-label="Lihat"><i class="bi bi-eye"></i></a>
    @endif
    @if ($edit)
        <a href="{{ $edit }}" class="btn btn-sm btn-outline-secondary btn-icon-sm" data-bs-toggle="tooltip" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
    @endif
    @if ($delete)
        <x-delete-button :action="$delete" label="" :message="$deleteMessage" />
    @endif
</div>
