{{-- Dipakai create dan edit. Di create, $supplier tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama supplier" :value="$supplier->name ?? ''" required maxlength="150" />
<x-input name="phone" label="Telepon / WhatsApp" :value="$supplier->phone ?? ''" required maxlength="30" />
<x-input name="email" label="Email" type="email" :value="$supplier->email ?? ''" maxlength="150" />

<div class="mb-3">
    <label for="address" class="form-label">Alamat</label>
    <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $supplier->address ?? '') }}</textarea>
    @error('address')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

{{-- Saklar Aktif hanya di form ubah. Supplier baru selalu aktif. --}}
@isset($supplier)
    <x-active-switch :checked="$supplier->is_active" help="Supplier nonaktif tidak muncul di pilihan form pembelian dan barang, tapi riwayat pembeliannya tetap ada." />
@endisset
