{{-- Dipakai create dan edit. Di create, $unit tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama satuan" :value="$unit->name ?? ''" required maxlength="20" />

{{-- Saklar Aktif hanya di form ubah. Satuan baru selalu aktif. --}}
@isset($unit)
    <x-active-switch :checked="$unit->is_active" help="Satuan nonaktif tidak muncul di pilihan form barang." />
@endisset
