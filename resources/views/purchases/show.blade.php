@extends('layouts.app')

@section('title', $purchase->code)

@section('content')
    <x-page-header :title="'Pembelian ' . $purchase->code" :subtitle="$purchase->purchase_date->format('d/m/Y')">
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- Hapus khusus master. Stok dan HPP barang ikut dikembalikan. Terkunci kalau sudah ada stock opname sesudahnya (BR-19). --}}
        @if (\App\Support\PeriodLock::isLocked($purchase->purchase_date))
            <x-locked-badge :text="'Terkunci (opname ' . \App\Support\PeriodLock::lockedUntil()->format('d/m/Y') . ')'" />
        @elseif (auth()->user()->isMaster())
            <x-delete-button :action="route('purchases.destroy', $purchase)" />
        @endif
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <div class="text-muted small">Supplier</div>
                    <div class="fw-semibold">{{ $purchase->supplier->name }}</div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="text-muted small">Nomor nota supplier</div>
                    <div>{{ $purchase->supplier_invoice ?? '-' }}</div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="text-muted small">Dicatat oleh</div>
                    <div>{{ $purchase->user->name }}</div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="text-muted small">Dicatat pada</div>
                    <div>{{ $purchase->created_at->format('d/m/Y H:i') }}</div>
                </div>
                @if ($purchase->note)
                    <div class="col-12">
                        <div class="text-muted small">Catatan</div>
                        <div>{{ $purchase->note }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Barang ({{ $purchase->items->count() }})</div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Barang</th>
                        <th class="text-end">Jumlah</th>
                        <th class="text-end">Harga satuan</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->items as $line)
                        <tr>
                            <td class="text-nowrap">{{ $line->item->code }}</td>
                            <td>{{ $line->item->name }}</td>
                            <td class="text-end text-nowrap">{{ number_format($line->quantity, 2, ',', '.') }} {{ $line->item->unit }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($line->price, 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($line->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Total</th>
                        <th class="text-end text-nowrap">Rp {{ number_format($purchase->total, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <p class="text-muted small mt-3 mb-0">
        <i class="bi bi-lock me-1"></i>Pembelian yang sudah tersimpan tidak bisa diubah. Master bisa menghapusnya selama stok barangnya belum terpakai.
    </p>
@endsection
