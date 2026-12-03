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

    {{-- Grafik dan dua tabel memakai judul bagian dan kepala kartu yang sama gayanya --}}
    <section class="dashboard-section">
        <h2 class="section-title">Pergerakan barang</h2>
        <div class="card">
            <div class="card-header card-header-icon"><i class="bi bi-activity"></i>Barang masuk dan keluar 7 hari terakhir</div>
            <div class="card-body">
                <div class="chart-box">
                    <canvas id="stock-movement-chart"></canvas>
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
                const canvas = document.getElementById('stock-movement-chart');
                if (!canvas) return;

                const movements = @json($movements);

                new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: movements.map(row => row.label),
                        datasets: [
                            {
                                label: 'Masuk',
                                data: movements.map(row => row.qty_in),
                                borderColor: '#198754',
                                backgroundColor: 'rgba(25, 135, 84, 0.12)',
                                borderWidth: 2,
                                tension: 0.3,
                                fill: true,
                            },
                            {
                                label: 'Keluar',
                                data: movements.map(row => row.qty_out),
                                borderColor: '#dc3545',
                                backgroundColor: 'rgba(220, 53, 69, 0.12)',
                                borderWidth: 2,
                                tension: 0.3,
                                fill: true,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0 },
                            },
                        },
                    },
                });
            });
        </script>
    @endpush
@endsection
