@extends('layouts.app')

@section('title', 'Pembelian')

@section('content')
    <x-page-header title="Pembelian" subtitle="Barang masuk dari supplier" :create-url="route('purchases.create')" create-label="Pembelian baru" />

    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('purchases.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label for="from" class="form-label small mb-1">Dari tanggal</label>
                    <input type="date" name="from" id="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="to" class="form-label small mb-1">Sampai tanggal</label>
                    <input type="date" name="to" id="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-sm-8 col-lg-4">
                    <label for="supplier_id" class="form-label small mb-1">Supplier</label>
                    <select name="supplier_id" id="supplier_id" class="form-select form-select-sm">
                        <option value="">Semua supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-link">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Nota supplier</th>
                        <th class="text-end">Jumlah barang</th>
                        <th class="text-end">Total</th>
                        <th>Petugas</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="text-nowrap fw-semibold">{{ $purchase->code }}</td>
                            <td class="text-nowrap">{{ $purchase->purchase_date->format('d/m/Y') }}</td>
                            <td>{{ $purchase->supplier->name }}</td>
                            <td class="text-muted">{{ $purchase->supplier_invoice ?? '-' }}</td>
                            <td class="text-end">{{ $purchase->items_count }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                            <td>{{ $purchase->user->name }}</td>
                            <td class="text-end">
                                <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                {{ request()->hasAny(['from', 'to', 'supplier_id']) ? 'Tidak ada pembelian yang cocok dengan filter.' : 'Belum ada pembelian.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($purchases->hasPages())
            <div class="card-body border-top">
                {{ $purchases->links() }}
            </div>
        @endif
    </div>
@endsection
