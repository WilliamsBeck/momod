@extends('layouts.app')

@section('title', 'Supplier')

@section('content')
    <x-page-header title="Supplier" subtitle="Pemasok barang toko" :create-url="route('suppliers.create')" />

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Daftar supplier</span>
            <form method="GET" action="{{ route('suppliers.index') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau telepon">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
            </form>
        </div>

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
                            <td>{{ $supplier->phone }}</td>
                            <td class="text-muted">{{ $supplier->email ?? '-' }}</td>
                            <td class="text-end">{{ $supplier->items_count }}</td>
                            <td class="text-end">{{ $supplier->purchases_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <x-delete-button :action="route('suppliers.destroy', $supplier)" label="" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                {{ request('q') ? 'Supplier tidak ditemukan.' : 'Belum ada supplier.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="card-body border-top">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
@endsection
