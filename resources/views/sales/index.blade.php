@extends('layouts.app')

@section('title', 'Riwayat Penjualan')

@section('content')
    <x-page-header title="Riwayat penjualan" subtitle="Semua transaksi penjualan dari kasir" />

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('sales.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="q" class="form-label mb-1">Kode penjualan</label>
                    <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari kode, misalnya PJ-2026">
                </div>
                <div class="col-md-2">
                    <label for="date_from" class="form-label mb-1">Dari tanggal</label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm @error('date_from') is-invalid @enderror">
                    @error('date_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label for="date_to" class="form-label mb-1">Sampai tanggal</label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm @error('date_to') is-invalid @enderror">
                    @error('date_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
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
                    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th class="text-end">Jumlah barang</th>
                        <th class="text-end">Grand total</th>
                        <th>Metode bayar</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="fw-semibold">{{ $sale->code }}</td>
                            <td>{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</td>
                            <td>{{ $sale->user->name }}</td>
                            <td class="text-end">{{ $sale->items_count }}</td>
                            <td class="text-end">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                            <td>{{ $methods[$sale->payment_method] ?? $sale->payment_method }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak struk"><i class="bi bi-printer"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                {{ request()->hasAny(['q', 'date_from', 'date_to', 'payment_method']) ? 'Penjualan tidak ditemukan.' : 'Belum ada penjualan.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="card-body border-top">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
@endsection
