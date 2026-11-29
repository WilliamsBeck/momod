{{-- Dipakai create dan edit. Di create, $reason tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama alasan" :value="$reason->name ?? ''" required maxlength="100" />

<div class="mb-3">
    <label for="direction" class="form-label">Arah stok</label>
    <select id="direction" name="direction" class="form-select @error('direction') is-invalid @enderror" required>
        <option value="">Pilih arah stok</option>
        <option value="in" @selected(old('direction', $reason->direction ?? '') === 'in')>Menambah stok</option>
        <option value="out" @selected(old('direction', $reason->direction ?? '') === 'out')>Mengurangi stok</option>
    </select>
    @error('direction')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="form-check mb-3">
    <input type="hidden" name="is_loss" value="0">
    <input class="form-check-input" type="checkbox" id="is_loss" name="is_loss" value="1" @checked(old('is_loss', $reason->is_loss ?? false))>
    <label class="form-check-label" for="is_loss">Dihitung sebagai kerugian</label>
</div>

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('adjustment-reasons.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
