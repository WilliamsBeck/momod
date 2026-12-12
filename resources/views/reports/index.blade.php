@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <x-page-header title="Laporan" subtitle="Pilih laporan yang ingin dilihat atau dicetak" />

    {{-- Ringkasan bulan berjalan (admin hanya jumlah dokumen) --}}
    <div class="report-section-title">
        Ringkasan bulan ini
        <span>{{ now()->startOfMonth()->format('d/m/Y') }} - {{ now()->format('d/m/Y') }}</span>
    </div>
    <div class="row g-3 row-cols-1 row-cols-sm-2 {{ count($summary) > 2 ? 'row-cols-lg-3 row-cols-xxl-5' : '' }} mb-4">
        @foreach ($summary as $line)
            <x-stat-card :icon="$line['icon']" :tone="$line['tone']" :label="$line['label']"
                         :value="$line['value']" :note="$line['note'] ?? null" />
        @endforeach
    </div>

    {{-- Daftar laporan: satu kartu per grup, isinya baris yang bisa diklik --}}
    @php($groupIcons = ['Transaksi' => 'bi-arrow-left-right', 'Stok' => 'bi-boxes', 'Keuangan' => 'bi-wallet2'])
    <div class="report-section-title">Daftar laporan</div>
    <div class="row g-3">
        @foreach ($groups as $group => $groupCards)
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header card-header-icon"><i class="bi {{ $groupIcons[$group] ?? 'bi-folder' }}"></i>{{ $group }}</div>
                    <div class="list-group list-group-flush">
                        @foreach ($groupCards as $card)
                            @if ($card['url'])
                                {{-- Route sudah ada: baris bisa diklik --}}
                                <a href="{{ $card['url'] }}" class="list-group-item list-group-item-action report-item">
                                    <span class="report-icon"><i class="bi {{ $card['icon'] }}"></i></span>
                                    <span class="report-text">
                                        <span class="report-title">{{ $card['title'] }}</span>
                                        <span class="report-desc">{{ $card['description'] }}</span>
                                    </span>
                                    <i class="bi bi-chevron-right report-arrow"></i>
                                </a>
                            @else
                                {{-- Route belum dibuat: abu-abu, tanpa link --}}
                                <div class="list-group-item report-item text-muted" aria-disabled="true">
                                    <span class="report-icon"><i class="bi {{ $card['icon'] }}"></i></span>
                                    <span class="report-text">
                                        <span class="report-title">{{ $card['title'] }} <span class="badge text-bg-secondary ms-1">Segera</span></span>
                                        <span class="report-desc">{{ $card['description'] }}</span>
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
