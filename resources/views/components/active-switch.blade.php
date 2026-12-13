{{-- Saklar Aktif / Nonaktif di form ubah data master (kategori, supplier, barang, satuan). --}}
{{-- Contoh: <x-active-switch :checked="$category->is_active" help="Kategori nonaktif tidak muncul di pilihan form barang." /> --}}
{{-- Input hidden 0 dikirim dulu, jadi saklar yang dimatikan terbaca 0 (checkbox mati tidak ikut terkirim). --}}
@props(['checked' => true, 'label' => 'Aktif', 'help' => null])

<div class="mb-3">
    <input type="hidden" name="is_active" value="0">
    <div class="form-check form-switch">
        <input class="form-check-input @error('is_active') is-invalid @enderror" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
               @checked(old('is_active', $checked))>
        <label class="form-check-label" for="is_active">{{ $label }}</label>
    </div>
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
    @error('is_active')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
