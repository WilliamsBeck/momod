@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-page-header title="Dashboard" subtitle="Ringkasan stok dan penjualan toko" />

    {{-- Ringkasan umum: bisa dilihat master maupun admin --}}
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="stat-label">Jumlah barang</div>
                    <div class="stat-value">{{ number_format($totalItems, 0, ',', '.') }}</div>
                    <div class="text-muted small mt-1">Seluruh barang di data master</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="stat-label">Barang menipis</div>
                    <div class="stat-value {{ $lowStockCount > 0 ? 'text-warning' : '' }}">{{ number_format($lowStockCount, 0, ',', '.') }}</div>
                    <div class="text-muted small mt-1">Stok sudah menyentuh batas minimum</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="stat-label">Nota penjualan hari ini</div>
                    <div class="stat-value">{{ number_format($todaySalesCount, 0, ',', '.') }}</div>
                    <div class="text-muted small mt-1">Jumlah nota yang tercatat hari ini</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan keuangan: khusus master (pemilik toko) --}}
    @if (auth()->user()->isMaster())
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="stat-label">Omzet hari ini</div>
                        <div class="stat-value text-success">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
                        <div class="text-muted small mt-1">Total nota hari ini setelah diskon</div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="stat-label">Nilai stok</div>
                        <div class="stat-value">Rp {{ number_format($stockValue, 0, ',', '.') }}</div>
                        <div class="text-muted small mt-1">Stok saat ini dikali HPP rata-rata</div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="stat-label">Kerugian bulan ini</div>
                        <div class="stat-value {{ $monthLoss > 0 ? 'text-danger' : '' }}">Rp {{ number_format($monthLoss, 0, ',', '.') }}</div>
                        <div class="text-muted small mt-1">Barang rusak, hilang, dan kedaluwarsa</div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="stat-label">Laba kotor bulan ini</div>
                        <div class="stat-value {{ $monthGrossProfit < 0 ? 'text-danger' : 'text-success' }}">Rp {{ number_format($monthGrossProfit, 0, ',', '.') }}</div>
                        <div class="text-muted small mt-1">Penjualan dikurangi HPP dan diskon</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Grafik barang masuk dan keluar --}}
    <div class="card mb-3">
        <div class="card-header">Barang masuk dan keluar 7 hari terakhir</div>
        <div class="card-body">
            <div style="height: 320px">
                <canvas id="stock-movement-chart"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- 5 barang terlaris --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">5 barang terlaris</div>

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
                                    <td class="text-end text-nowrap">Rp {{ number_format($row->total_sales, 0, ',', '.') }}</td>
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
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">5 barang menipis</div>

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
