{{-- Dipakai create & edit --}}
<x-input name="name" label="Nama kategori" :value="$category->name ?? ''" required maxlength="100" />
<x-input name="description" label="Keterangan" :value="$category->description ?? ''" maxlength="255" />

{{-- Switch Aktif cuma ada di form ubah, data baru selalu aktif --}}
@isset($category)
    <x-active-switch :checked="$category->is_active" help="Kategori nonaktif tidak muncul di pilihan form barang, tapi tetap ada di laporan." />
@endisset
