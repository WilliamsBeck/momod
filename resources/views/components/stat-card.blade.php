{{-- Kartu angka ringkasan di dashboard: label kecil di kiri, ikon di kanan atas, angka besar, lalu baris perbandingan. --}}
{{-- Contoh: <x-stat-card icon="box-seam" tone="blue" label="Jumlah barang" value="120" note="Seluruh barang di data master" /> --}}
{{-- Dengan perbandingan: <x-stat-card ... :change="12.5" compare="dari kemarin" /> -> "+12,5% dari kemarin" hijau --}}
{{-- tone    : warna kotak ikon (blue, amber, teal, violet, red, green) --}}
{{-- status  : warna angka, hanya untuk makna (warning, danger, success); kosong = warna biasa --}}
{{-- compare : teks pembanding ("dari kemarin"). Kalau diisi, kartu menampilkan baris perbandingan --}}
{{-- change  : persen perubahan (null = belum ada data pembanding) --}}
{{-- col     : class kolom grid (bawaan "col") --}}
{{-- inverse : true kalau naik itu buruk (misalnya kerugian), jadi naik berwarna merah --}}
{{-- primary : kartu biru penuh untuk angka utama --}}
@props(['icon', 'tone' => 'blue', 'label', 'value', 'note' => null, 'status' => null,
        'change' => null, 'compare' => null, 'inverse' => false, 'primary' => false, 'col' => 'col'])

@php
    // Kartu tanpa teks pembanding memang tidak punya perbandingan
    $hasCompare = $compare !== null;
    if ($hasCompare && $change !== null) {
        $good = $inverse ? $change < 0 : $change > 0;
        $changeClass = $change == 0 ? 'is-flat' : ($good ? 'is-up' : 'is-down');
        $changeIcon = $change > 0 ? 'bi-arrow-up-short' : ($change < 0 ? 'bi-arrow-down-short' : 'bi-dash');
    }
@endphp

<div class="{{ $col }}">
    <div class="card stat-card h-100 {{ $primary ? 'is-primary' : '' }}">
        <div class="card-body">
            <div class="stat-head">
                <span class="stat-label">{{ $label }}</span>
                <span class="stat-icon stat-icon-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span>
            </div>
            <div class="stat-value {{ $status ? 'is-' . $status : '' }}">{{ $value }}</div>
            @if ($hasCompare || $note)
                <div class="stat-foot">
                    @if ($hasCompare)
                        @if ($change === null)
                            <span class="stat-change is-flat">Belum ada data {{ str_replace('dari ', '', $compare) }}</span>
                        @else
                            <span class="stat-change {{ $changeClass }}"><i class="bi {{ $changeIcon }}"></i>{{ Format::persen($change) }}</span>
                            <span>{{ $compare }}</span>
                        @endif
                    @elseif ($note)
                        <span class="stat-note">{{ $note }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
