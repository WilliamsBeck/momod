@extends('layouts.app')

@section('title', 'Laporan Pembelian')

@section('content')
    <x-page-header title="Laporan pembelian" subtitle="Rekap pembelian barang dari supplier per periode">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-primary">
            <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.purchases') }}" class="row g-2 align-items-end">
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
                    <label for="supplier" class="form-label mb-1">Supplier</label>
                    <select id="supplier" name="supplier" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier') == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    <a href="{{ route('reports.purchases') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Jumlah transaksi</div>
                    <div class="fs-4 fw-bold">{{ number_format($summary['count'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Total pembelian</div>
                    <div class="fs-4 fw-bold">Rp {{ number_format($summary['total'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Rekap per supplier, urut dari total belanja terbesar --}}
    <div class="card mb-3">
        <div class="card-header">Rekap per supplier</div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th class="text-end">Jumlah transaksi</th>
                        <th class="text-end">Total belanja</th>
                        <th class="text-end">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary['per_supplier'] as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['name'] }}</td>
                            <td class="text-end">{{ number_format($row['count'], 0, ',', '.') }} transaksi</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($row['percent'], 1, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Tidak ada pembelian pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            Pembelian {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Supplier</th>
                        <th>No. nota</th>
                        <th class="text-end">Jumlah barang</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d/m/Y') }}</td>
                            <td class="fw-semibold">{{ $purchase->code }}</td>
                            <td>{{ $purchase->supplier->name }}</td>
                            <td>{{ $purchase->supplier_invoice ?? '-' }}</td>
                            <td class="text-end">{{ $purchase->items_count }}</td>
                            <td class="text-end">Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Tidak ada pembelian pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
