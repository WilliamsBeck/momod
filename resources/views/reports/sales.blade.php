@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
    <x-page-header title="Laporan penjualan" subtitle="Rekap transaksi penjualan per periode">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-primary">
            <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.sales') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="date_from" class="form-label mb-1">Dari tanggal</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm @error('date_from') is-invalid @enderror">
                    @error('date_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label for="date_to" class="form-label mb-1">Sampai tanggal</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm @error('date_to') is-invalid @enderror">
                    @error('date_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label for="payment_method" class="form-label mb-1">Metode bayar</label>
                    <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}" @selected(request('payment_method') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    <a href="{{ route('reports.sales') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Jumlah transaksi</div>
                    <div class="fs-4 fw-bold">{{ number_format($summary['count'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Total omzet</div>
                    <div class="fs-4 fw-bold">Rp {{ number_format($summary['total'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Rekap per metode bayar</div>
                    <table class="table table-sm mb-0">
                        <tbody>
                            @foreach ($summary['per_method'] as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="text-end text-muted">{{ $row['count'] }} transaksi</td>
                                    <td class="text-end">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            Penjualan {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Kasir</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Diskon</th>
                        <th class="text-end">Grand total</th>
                        <th>Metode</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y') }}</td>
                            <td class="fw-semibold"><a href="{{ route('sales.show', $sale) }}" class="text-decoration-none">{{ $sale->code }}</a></td>
                            <td>{{ $sale->user->name }}</td>
                            <td class="text-end">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($sale->discount, 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                            <td>{{ $methods[$sale->payment_method] ?? $sale->payment_method }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Tidak ada penjualan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
