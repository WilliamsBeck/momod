@extends('layouts.app')

@section('title', 'Supplier')

@section('content')
    <x-page-header title="Supplier" subtitle="Pemasok barang toko" :create-url="route('suppliers.create')" />

    <x-filter-bar :action="route('suppliers.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau telepon" autofocus>
        </div>
        <div class="col-sm-4 col-lg-2">
            <label for="status" class="form-label">Status</label>
            <select name="status" id="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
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
                        <th>Status</th>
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
                            <td><x-status-badge :status="$supplier->is_active ? 'active' : 'inactive'" /></td>
                            <td class="text-end">
                                <x-row-actions :show="route('suppliers.show', $supplier)" :edit="route('suppliers.edit', $supplier)" :delete="route('suppliers.destroy', $supplier)">
                                    <x-toggle-active-button :action="route('suppliers.toggle-active', $supplier)" :active="$supplier->is_active" :name="$supplier->name" />
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="7"
                                       :message="request()->hasAny(['q', 'status']) ? 'Supplier tidak ditemukan.' : 'Belum ada supplier.'"
                                       :action-url="request()->hasAny(['q', 'status']) ? null : route('suppliers.create')" action-label="Tambah supplier" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$suppliers" />
    </div>
@endsection
