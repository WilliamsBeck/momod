{{-- Kartu angka ringkasan di dashboard. --}}
{{-- Contoh: <x-stat-card icon="box-seam" tone="blue" label="Jumlah barang" value="120" note="Seluruh barang di data master" /> --}}
{{-- tone   : warna lingkaran ikon (blue, amber, teal, violet, red, green) --}}
{{-- status : warna angka, hanya untuk makna (warning, danger, success); kosong = warna biasa --}}
@props(['icon', 'tone' => 'blue', 'label', 'value', 'note' => null, 'status' => null])

<div class="col">
    <div class="card stat-card h-100">
        <div class="card-body">
            <div class="stat-head">
                <span class="stat-icon stat-icon-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span>
                <span class="stat-label">{{ $label }}</span>
            </div>
            <div class="stat-value {{ $status ? 'is-' . $status : '' }}">{{ $value }}</div>
            @if ($note)
                <div class="stat-note">{{ $note }}</div>
            @endif
        </div>
    </div>
</div>
