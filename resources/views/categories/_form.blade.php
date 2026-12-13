{{-- Dipakai create dan edit. Di create, $category tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama kategori" :value="$category->name ?? ''" required maxlength="100" />
<x-input name="description" label="Keterangan" :value="$category->description ?? ''" maxlength="255" />

{{-- Saklar Aktif hanya di form ubah. Kategori baru selalu aktif. --}}
@isset($category)
    <x-active-switch :checked="$category->is_active" help="Kategori nonaktif tidak muncul di pilihan form barang, tapi tetap ada di laporan." />
@endisset
