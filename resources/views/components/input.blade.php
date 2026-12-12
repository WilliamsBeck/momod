{{-- Contoh: <x-input name="name" label="Nama Barang" :value="$item->name ?? ''" required help="Teks bantuan kecil" /> --}}
{{-- Kalau ada atribut required, label otomatis diberi tanda * merah. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label {{ $attributes->has('required') ? 'required' : '' }}">{{ $label }}</label>
    <input
        type="{{ $type }}"
        id="{{ $name }}"
        name="{{ $name }}"
        value="{{ $type === 'password' ? '' : old($name, $value) }}"
        {{ $attributes->merge(['class' => 'form-control' . ($errors->has($name) ? ' is-invalid' : '')]) }}
    >
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
