@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $isMaster = auth()->user()->isMaster();
        $user = auth()->user();
    @endphp

    {{-- Sambutan tanpa latar, dengan tombol cepat ke POS --}}
    <section class="welcome-banner">
        <div>
            <h1 class="welcome-title">Selamat datang, {{ $user->name }}!</h1>
            <p class="welcome-sub">{{ Format::tanggalPanjang(now()) }}. Ringkasan stok dan penjualan toko hari ini.</p>
        </div>
        <div class="welcome-actions">
            <a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="bi bi-cart3 me-1"></i>Transaksi POS</a>
        </div>
    </section>

    {{-- Kartu angka. Angka keuangan khusus master. --}}
    @if ($isMaster)
        {{-- Omzet paling lebar di layar kecil, lalu 3 + 2 kartu --}}
        <div class="row g-3 dashboard-section">
            <x-stat-card icon="cash-stack" tone="blue" label="Omzet hari ini" primary col="col-12 col-lg-4"
                         :value="Format::rupiah($todayRevenue)"
                         :change="$revenueChange" compare="dari kemarin" />

            <x-stat-card icon="receipt" tone="violet" label="Nota penjualan hari ini" col="col-sm-6 col-lg-4"
                         :value="number_format($todaySalesCount, 0, ',', '.')"
                         :change="$salesCountChange" compare="dari kemarin" />

            <x-stat-card icon="archive" tone="teal" label="Nilai stok" col="col-sm-6 col-lg-4"
                         :value="Format::rupiah($stockValue)"
                         note="Stok saat ini dikali HPP rata-rata" />

            <x-stat-card icon="graph-up-arrow" tone="green" label="Laba kotor bulan ini" col="col-sm-6"
                         :value="Format::rupiah($monthGrossProfit)"
                         :status="$monthGrossProfit < 0 ? 'danger' : null"
                         :change="$profitChange" compare="dari bulan lalu" />

            <x-stat-card icon="graph-down-arrow" tone="red" label="Kerugian bulan ini" col="col-sm-6"
                         :value="Format::rupiah($monthLoss)"
                         :change="$lossChange" compare="dari bulan lalu" inverse />
        </div>
    @else
        <div class="row g-3 dashboard-section row-cols-1 row-cols-md-3">
            <x-stat-card icon="receipt" tone="violet" label="Nota penjualan hari ini"
                         :value="number_format($todaySalesCount, 0, ',', '.')"
                         :change="$salesCountChange" compare="dari kemarin" />

            <x-stat-card icon="box-seam" tone="blue" label="Jumlah barang"
                         :value="number_format($totalItems, 0, ',', '.')"
                         note="Seluruh barang di data master" />

            <x-stat-card icon="exclamation-triangle" tone="amber" label="Barang menipis"
                         :value="number_format($lowStockCount, 0, ',', '.')"
                         :status="$lowStockCount > 0 ? 'warning' : null"
                         note="Stok sudah menyentuh batas minimum" />
        </div>
    @endif

    <div class="row g-3">
        {{-- Kolom kiri (lebar): grafik dan barang menipis --}}
        <div class="col-xl-8 d-flex flex-column gap-3">
            {{-- Grafik omzet dan laba kotor 30 hari. Angka keuangan, jadi khusus master. --}}
            @if ($isMaster)
                <div class="card">
                    <div class="card-header chart-header">
                        <span class="card-header-icon"><i class="bi bi-graph-up"></i>Penjualan 30 hari terakhir</span>
                        <span class="chart-summary">
                            <span><i class="legend-dot is-revenue"></i>Omzet <strong>{{ Format::rupiah(collect($salesChart)->sum('revenue')) }}</strong></span>
                            <span><i class="legend-dot is-profit"></i>Laba kotor <strong>{{ Format::rupiah(collect($salesChart)->sum('gross_profit')) }}</strong></span>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="chart-box">
                            <canvas id="sales-chart"></canvas>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 5 barang menipis, menaut ke kartu stok. flex-grow-1 supaya bawahnya sejajar dengan kolom kanan. --}}
            <div class="card flex-grow-1">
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
                                    <td class="fw-semibold">{{ $item->name }}</td>
                                    <td class="text-end">{{ Format::qty($item->stock, $item->unit) }}</td>
                                    <td class="text-end">{{ Format::qty($item->min_stock, $item->unit) }}</td>
                                    <td><x-status-badge :status="$item->stockStatus()" /></td>
                                    <td class="text-end">
                                        <x-row-actions>
                                            <a href="{{ route('stock-cards.index', ['item_id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary btn-icon-sm"
                                               data-bs-toggle="tooltip" title="Kartu Stok" aria-label="Kartu Stok"><i class="bi bi-journal-text"></i></a>
                                        </x-row-actions>
                                    </td>
                                </tr>
                            @empty
                                <x-empty-state :colspan="6" icon="check2-circle" message="Semua stok masih aman." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Kolom kanan (sempit): perlu perhatian dan barang terlaris --}}
        <div class="col-xl-4 d-flex flex-column gap-3">
            <div class="attention-card">
                <div class="attention-head">
                    <span>Perlu perhatian</span>
                    <i class="bi bi-bell"></i>
                </div>
                <div class="attention-stats">
                    <div>
                        <div class="attention-label">Barang menipis</div>
                        <div class="attention-value">{{ number_format($lowStockCount - $outOfStockCount, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="attention-label">Barang habis</div>
                        <div class="attention-value">{{ number_format($outOfStockCount, 0, ',', '.') }}</div>
                    </div>
                </div>
                <p class="attention-note">Jumlah barang di data master: {{ number_format($totalItems, 0, ',', '.') }}</p>
                <a href="{{ route('stocks.index', ['status' => 'low']) }}" class="btn btn-glass w-100">
                    Buka Stok Barang<i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            {{-- flex-grow-1 supaya bawahnya sejajar dengan kolom kiri --}}
            <div class="card flex-grow-1">
                <div class="card-header card-header-icon"><i class="bi bi-trophy"></i>5 barang terlaris</div>
                <div class="list-group list-group-flush activity-list">
                    @if ($isMaster && $topItems->isNotEmpty())
                        <div class="list-group-item activity-caption">
                            <span>Barang dan jumlah terjual</span>
                            <span>Total penjualan</span>
                        </div>
                    @endif
                    @forelse ($topItems as $index => $row)
                        <div class="list-group-item activity-item">
                            <span class="activity-rank">{{ $index + 1 }}</span>
                            <span class="activity-main">
                                <span class="activity-title">{{ $row->name }}</span>
                                <span class="activity-sub">{{ $row->code }} · {{ Format::qty($row->total_qty, $row->unit) }}</span>
                            </span>
                            @if ($isMaster)
                                <span class="activity-amount">{{ Format::rupiah($row->total_sales) }}</span>
                            @endif
                        </div>
                    @empty
                        <x-empty-state icon="cart" message="Belum ada penjualan." />
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @if ($isMaster)
        @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const canvas = document.getElementById('sales-chart');
                    if (!canvas) return;

                    const days = @json($salesChart);

                    // Omzet memakai aksen biru di public/css/app.css, laba kotor hijau seperti kartu laba
                    const styles = getComputedStyle(document.documentElement);
                    const accentRgb = styles.getPropertyValue('--bs-primary-rgb').trim() || '47, 91, 211';
                    const profitColor = '#1e8a4c';

                    const rupiah = value => 'Rp ' + Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 });
                    // Sumbu kiri dibuat ringkas: Rp 1,2 jt
                    const shortRupiah = value => 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(value);
                    // Di layar sempit label tanggal dikurangi supaya tidak menumpuk
                    const tickLimit = width => width < 576 ? 6 : 10;

                    // Area lembut di bawah garis omzet: biru memudar ke bawah
                    const area = canvas.getContext('2d').createLinearGradient(0, 0, 0, 300);
                    area.addColorStop(0, `rgba(${accentRgb}, 0.18)`);
                    area.addColorStop(1, `rgba(${accentRgb}, 0)`);

                    new Chart(canvas, {
                        type: 'line',
                        data: {
                            labels: days.map(day => day.label),
                            datasets: [
                                {
                                    label: 'Omzet',
                                    data: days.map(day => day.revenue),
                                    borderColor: `rgb(${accentRgb})`,
                                    backgroundColor: area,
                                    fill: true,
                                    borderWidth: 2.5,
                                    tension: 0.4,
                                    pointRadius: 0,
                                    pointHoverRadius: 5,
                                },
                                {
                                    label: 'Laba kotor',
                                    data: days.map(day => day.gross_profit),
                                    borderColor: profitColor,
                                    backgroundColor: profitColor,
                                    borderWidth: 2,
                                    borderDash: [5, 4],
                                    tension: 0.4,
                                    pointRadius: 0,
                                    pointHoverRadius: 5,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    border: { display: false },
                                    ticks: { color: '#8a91a2', autoSkip: true, maxRotation: 0, maxTicksLimit: tickLimit(canvas.parentElement.clientWidth) },
                                },
                                y: {
                                    beginAtZero: true,
                                    border: { display: false },
                                    grid: { color: 'rgba(29, 36, 51, 0.06)' },
                                    ticks: { color: '#8a91a2', callback: shortRupiah },
                                },
                            },
                            plugins: {
                                // Legenda sudah ada di kepala kartu (kanan atas)
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: `rgb(${accentRgb})`,
                                    padding: 10,
                                    cornerRadius: 8,
                                    displayColors: false,
                                    callbacks: {
                                        label: ctx => ctx.dataset.label + ': ' + rupiah(ctx.parsed.y),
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
    @endif
@endsection
