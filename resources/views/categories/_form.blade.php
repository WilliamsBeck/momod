{{-- Dipakai create dan edit. Di create, $category tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama kategori" :value="$category->name ?? ''" required maxlength="100" />
<x-input name="description" label="Keterangan" :value="$category->description ?? ''" maxlength="255" />
