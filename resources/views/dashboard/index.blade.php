@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-page-header title="Dashboard" subtitle="Ringkasan stok dan penjualan toko" />

    @php
        $isMaster = auth()->user()->isMaster();
        $rupiah = fn ($amount) => 'Rp ' . number_format($amount, 0, ',', '.');
    @endphp

    {{-- Baris 1: stok. Nilai stok khusus master. Jumlah kolom mengikuti jumlah kartu supaya tetap penuh. --}}
    <section class="dashboard-section">
        <h2 class="section-title">Stok</h2>
        <div class="row g-3 {{ $isMaster ? 'row-cols-1 row-cols-md-3' : 'row-cols-1 row-cols-sm-2' }}">
            <x-stat-card icon="box-seam" tone="blue" label="Jumlah barang"
                         :value="number_format($totalItems, 0, ',', '.')"
                         note="Seluruh barang di data master" />

            <x-stat-card icon="exclamation-triangle" tone="amber" label="Barang menipis"
                         :value="number_format($lowStockCount, 0, ',', '.')"
                         :status="$lowStockCount > 0 ? 'warning' : null"
                         note="Stok sudah menyentuh batas minimum" />

            @if ($isMaster)
                <x-stat-card icon="archive" tone="teal" label="Nilai stok"
                             :value="$rupiah($stockValue)"
                             note="Stok saat ini dikali HPP rata-rata" />
            @endif
        </div>
    </section>

    {{-- Baris 2: penjualan dan keuangan. Tiga kartu terakhir khusus master. --}}
    <section class="dashboard-section">
        <h2 class="section-title">Penjualan dan keuangan</h2>
        <div class="row g-3 {{ $isMaster ? 'row-cols-1 row-cols-sm-2 row-cols-xl-4' : 'row-cols-1' }}">
            <x-stat-card icon="receipt" tone="violet" label="Nota penjualan hari ini"
                         :value="number_format($todaySalesCount, 0, ',', '.')"
                         note="Jumlah nota yang tercatat hari ini" />

            @if ($isMaster)
                <x-stat-card icon="cash-stack" tone="blue" label="Omzet hari ini"
                             :value="$rupiah($todayRevenue)"
                             note="Total nota hari ini setelah diskon" />

                <x-stat-card icon="graph-down-arrow" tone="red" label="Kerugian bulan ini"
                             :value="$rupiah($monthLoss)"
                             :status="$monthLoss > 0 ? 'danger' : null"
                             note="Barang rusak, hilang, dan kedaluwarsa" />

                <x-stat-card icon="graph-up-arrow" tone="green" label="Laba kotor bulan ini"
                             :value="$rupiah($monthGrossProfit)"
                             :status="$monthGrossProfit < 0 ? 'danger' : 'success'"
                             note="Penjualan dikurangi HPP dan diskon" />
            @endif
        </div>
    </section>

    {{-- Grafik penjualan 30 hari. Master: omzet (batang) dan jumlah nota (garis). Admin: jumlah nota saja. --}}
    <section class="dashboard-section">
        <h2 class="section-title">Tren penjualan</h2>
        <div class="card">
            <div class="card-header chart-header">
                <span class="card-header-icon"><i class="bi bi-bar-chart-line"></i>Penjualan 30 hari terakhir</span>
                <span class="chart-summary">
                    <span><strong>{{ number_format(collect($salesChart)->sum('count'), 0, ',', '.') }}</strong> nota</span>
                    @if ($isMaster)
                        <span>Omzet <strong>{{ $rupiah(collect($salesChart)->sum('revenue')) }}</strong></span>
                    @endif
                </span>
            </div>
            <div class="card-body">
                <div class="chart-box">
                    <canvas id="sales-chart"></canvas>
                </div>
            </div>
        </div>
    </section>

    <section class="dashboard-section">
        <div class="row g-3">
            {{-- 5 barang terlaris --}}
            <div class="col-xxl-6">
                <div class="card h-100">
                    <div class="card-header card-header-icon"><i class="bi bi-trophy"></i>5 barang terlaris</div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Barang</th>
                                    <th class="text-end">Terjual</th>
                                    <th class="text-end">Total penjualan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topItems as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ $row->code }}</td>
                                        <td>{{ $row->name }}</td>
                                        <td class="text-end text-nowrap">{{ number_format($row->total_qty, 2, ',', '.') }} {{ $row->unit }}</td>
                                        <td class="text-end text-nowrap">{{ $rupiah($row->total_sales) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Belum ada penjualan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- 5 barang menipis --}}
            <div class="col-xxl-6">
                <div class="card h-100">
                    <div class="card-header card-header-icon"><i class="bi bi-exclamation-triangle"></i>5 barang menipis</div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Barang</th>
                                    <th class="text-end">Stok</th>
                                    <th class="text-end">Minimum</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lowItems as $item)
                                    <tr>
                                        <td class="text-nowrap">{{ $item->code }}</td>
                                        <td>{{ $item->name }}</td>
                                        <td class="text-end text-nowrap">{{ number_format($item->stock, 2, ',', '.') }} {{ $item->unit }}</td>
                                        <td class="text-end text-nowrap">{{ number_format($item->min_stock, 2, ',', '.') }} {{ $item->unit }}</td>
                                        <td>
                                            @if ($item->stockStatus() === 'Habis')
                                                <span class="badge text-bg-danger">Habis</span>
                                            @else
                                                <span class="badge text-bg-warning">Menipis</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('stock-cards.index', ['item_id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="bi bi-journal-text me-1"></i>Kartu Stok
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Semua stok masih aman.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const canvas = document.getElementById('sales-chart');
                if (!canvas) return;

                // Untuk admin, data dari controller tidak berisi revenue sama sekali
                const days = @json($salesChart);
                const isMaster = @json($isMaster);

                // Warna mengikuti aksen biru di public/css/app.css
                const styles = getComputedStyle(document.documentElement);
                const accent = styles.getPropertyValue('--accent').trim() || '#2f5bd3';
                const accentRgb = styles.getPropertyValue('--bs-primary-rgb').trim() || '47, 91, 211';

                const rupiah = value => 'Rp ' + Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 });
                // Sumbu kiri dibuat ringkas: Rp 1,2 jt
                const shortRupiah = value => 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(value);
                // Di layar sempit label tanggal dikurangi supaya tidak menumpuk
                const tickLimit = width => width < 576 ? 6 : 10;

                const countLine = {
                    type: 'line',
                    label: 'Nota',
                    data: days.map(day => day.count),
                    borderColor: accent,
                    backgroundColor: isMaster ? accent : `rgba(${accentRgb}, 0.12)`,
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 4,
                    tension: 0.3,
                    fill: !isMaster,
                    yAxisID: isMaster ? 'yCount' : 'y',
                    order: 0,   // garis digambar di atas batang
                };

                const datasets = isMaster
                    ? [{
                        type: 'bar',
                        label: 'Omzet',
                        data: days.map(day => day.revenue),
                        backgroundColor: `rgba(${accentRgb}, 0.25)`,
                        hoverBackgroundColor: `rgba(${accentRgb}, 0.4)`,
                        borderRadius: 4,
                        yAxisID: 'y',
                        order: 1,
                    }, countLine]
                    : [countLine];

                const scales = {
                    x: {
                        grid: { display: false },
                        ticks: { autoSkip: true, maxRotation: 0, maxTicksLimit: tickLimit(canvas.parentElement.clientWidth) },
                    },
                    y: isMaster
                        ? { position: 'left', beginAtZero: true, ticks: { callback: shortRupiah } }
                        : { beginAtZero: true, ticks: { precision: 0 } },
                };
                if (isMaster) {
                    // Sumbu kanan untuk jumlah nota. Garis bantunya tidak digambar supaya tidak dobel.
                    scales.yCount = { position: 'right', beginAtZero: true, ticks: { precision: 0 }, grid: { drawOnChartArea: false } };
                }

                new Chart(canvas, {
                    data: { labels: days.map(day => day.label), datasets: datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: scales,
                        plugins: {
                            legend: { display: isMaster },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ctx.dataset.label === 'Omzet'
                                        ? 'Omzet: ' + rupiah(ctx.parsed.y)
                                        : 'Nota: ' + ctx.parsed.y,
                                },
                            },
                        },
                        onResize: (chart, size) => {
                            chart.options.scales.x.ticks.maxTicksLimit = tickLimit(size.width);
                        },
                    },
                });
            });
        </script>
    @endpush
@endsection
