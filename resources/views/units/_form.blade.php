{{-- Dipakai create & edit --}}
<x-input name="name" label="Nama satuan" :value="$unit->name ?? ''" required maxlength="20" />

{{-- Switch Aktif cuma ada di form ubah, data baru selalu aktif --}}
@isset($unit)
    <x-active-switch :checked="$unit->is_active" help="Satuan nonaktif tidak muncul di pilihan form barang." />
@endisset
