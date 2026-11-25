@extends('layouts.app')

@section('title', $supplier->name)

@section('content')
    <x-page-header :title="$supplier->name" :subtitle="$supplier->phone">
        <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Ubah
        </a>
    </x-page-header>

    <div class="card mb-4">
        <div class="card-header">Informasi supplier</div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Telepon</dt>
                <dd class="col-sm-9">{{ $supplier->phone }}</dd>

                <dt class="col-sm-3">Email</dt>
                <dd class="col-sm-9">{{ $supplier->email ?? '-' }}</dd>

                <dt class="col-sm-3">Alamat</dt>
                <dd class="col-sm-9 mb-0">{{ $supplier->address ?? '-' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Riwayat pembelian ({{ $purchases->total() }})</div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>No. nota supplier</th>
                        <th>Petugas</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td>{{ $purchase->code }}</td>
                            <td>{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d/m/Y H:i') }}</td>
                            <td>{{ $purchase->supplier_invoice ?? '-' }}</td>
                            <td>{{ $purchase->user->name }}</td>
                            <td class="text-end">Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada pembelian dari supplier ini.</td>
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
