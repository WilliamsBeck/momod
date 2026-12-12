@extends('layouts.app')

@section('title', 'Pembelian')

@section('content')
    <x-page-header title="Pembelian" subtitle="Barang masuk dari supplier" :create-url="route('purchases.create')" create-label="Pembelian baru" />

    <x-filter-bar :action="route('purchases.index')">
        <div class="col-sm-6 col-lg-2">
            <label for="from" class="form-label">Dari tanggal</label>
            <input type="date" name="from" id="from" value="{{ request('from') }}" class="form-control form-control-sm">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="to" class="form-label">Sampai tanggal</label>
            <input type="date" name="to" id="to" value="{{ request('to') }}" class="form-control form-control-sm">
        </div>
        <div class="col-sm-8 col-lg-3">
            <label for="supplier_id" class="form-label">Supplier</label>
            <select name="supplier_id" id="supplier_id" class="form-select form-select-sm">
                <option value="">Semua supplier</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
    </x-filter-bar>

    <div class="card">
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
                            <td class="text-nowrap">{{ Format::tanggal($purchase->purchase_date) }}</td>
                            <td>{{ $purchase->supplier->name }}</td>
                            <td class="text-muted">{{ $purchase->supplier_invoice ?? '-' }}</td>
                            <td class="text-end">{{ $purchase->items_count }}</td>
                            <td class="text-end">{{ Format::rupiah($purchase->total) }}</td>
                            <td>{{ $purchase->user->name }}</td>
                            <td class="text-end">
                                <x-row-actions :show="route('purchases.show', $purchase)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="8"
                                       :message="request()->hasAny(['from', 'to', 'supplier_id']) ? 'Tidak ada pembelian yang cocok dengan filter.' : 'Belum ada pembelian.'"
                                       :action-url="request()->hasAny(['from', 'to', 'supplier_id']) ? null : route('purchases.create')" action-label="Pembelian baru" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$purchases" />
    </div>
@endsection
