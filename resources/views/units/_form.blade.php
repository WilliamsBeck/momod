{{-- Dipakai create dan edit. Di create, $unit tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama satuan" :value="$unit->name ?? ''" required maxlength="20" />

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('units.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
