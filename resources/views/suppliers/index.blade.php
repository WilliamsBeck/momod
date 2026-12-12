@extends('layouts.app')

@section('title', 'Supplier')

@section('content')
    <x-page-header title="Supplier" subtitle="Pemasok barang toko" :create-url="route('suppliers.create')" />

    <x-filter-bar :action="route('suppliers.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau telepon" autofocus>
        </div>
    </x-filter-bar>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Telepon</th>
                        <th>Email</th>
                        <th class="text-end">Jumlah barang</th>
                        <th class="text-end">Jumlah pembelian</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="fw-semibold">{{ $supplier->name }}</td>
                            <td class="text-nowrap">{{ $supplier->phone }}</td>
                            <td class="text-muted">{{ $supplier->email ?? '-' }}</td>
                            <td class="text-end">{{ $supplier->items_count }}</td>
                            <td class="text-end">{{ $supplier->purchases_count }}</td>
                            <td class="text-end">
                                <x-row-actions :show="route('suppliers.show', $supplier)" :edit="route('suppliers.edit', $supplier)" :delete="route('suppliers.destroy', $supplier)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="6"
                                       :message="request('q') ? 'Supplier tidak ditemukan.' : 'Belum ada supplier.'"
                                       :action-url="request('q') ? null : route('suppliers.create')" action-label="Tambah supplier" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$suppliers" />
    </div>
@endsection
