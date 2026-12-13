@extends('layouts.app')

@section('title', $supplier->name)

@section('content')
    <x-page-header :title="$supplier->name" :breadcrumb="['Supplier' => route('suppliers.index'), $supplier->name => null]">
        <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <x-toggle-active-button :action="route('suppliers.toggle-active', $supplier)" :active="$supplier->is_active" :name="$supplier->name" :small="false" />
        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Ubah
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-header">Informasi supplier</div>
        <div class="card-body">
            <div class="info-grid">
                <x-info-item label="Telepon / WhatsApp">{{ $supplier->phone }}</x-info-item>
                <x-info-item label="Status"><x-status-badge :status="$supplier->is_active ? 'active' : 'inactive'" /></x-info-item>
                <x-info-item label="Email">{{ $supplier->email }}</x-info-item>
                <x-info-item label="Jumlah pembelian">{{ $purchases->total() }}</x-info-item>
                <x-info-item label="Alamat" wide>{{ $supplier->address }}</x-info-item>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Riwayat pembelian</div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>No. nota supplier</th>
                        <th>Petugas</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="text-nowrap fw-semibold">{{ $purchase->code }}</td>
                            <td class="text-nowrap">{{ Format::tanggal($purchase->purchase_date) }}</td>
                            <td class="text-muted">{{ $purchase->supplier_invoice ?? '-' }}</td>
                            <td>{{ $purchase->user->name }}</td>
                            <td class="text-end">{{ Format::rupiah($purchase->total) }}</td>
                            <td class="text-end">
                                <x-row-actions :show="route('purchases.show', $purchase)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="6" message="Belum ada pembelian dari supplier ini." />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$purchases" />
    </div>
@endsection
