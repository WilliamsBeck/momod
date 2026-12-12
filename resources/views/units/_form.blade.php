{{-- Dipakai create dan edit. Di create, $unit tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama satuan" :value="$unit->name ?? ''" required maxlength="20" />
