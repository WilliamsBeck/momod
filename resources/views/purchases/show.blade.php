@extends('layouts.app')

@section('title', $purchase->code)

@section('content')
    <x-page-header :title="$purchase->code" subtitle="Pembelian dari supplier"
                   :breadcrumb="['Pembelian' => route('purchases.index'), $purchase->code => null]">
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- Hapus khusus master. Stok dan HPP barang ikut dikembalikan. Terkunci kalau sudah ada stock opname sesudahnya (BR-19). --}}
        @if (\App\Support\PeriodLock::isLocked($purchase->purchase_date))
            <x-locked-badge :text="'Terkunci (opname ' . Format::tanggal(\App\Support\PeriodLock::lockedUntil()) . ')'" />
        @elseif (auth()->user()->isMaster())
            <x-delete-button :action="route('purchases.destroy', $purchase)" :small="false"
                             message="Hapus data ini? Stok dan HPP barang dikembalikan seperti sebelum pembelian." />
        @endif
    </x-page-header>

    <div class="card mb-3">
        <div class="card-header">Informasi pembelian</div>
        <div class="card-body">
            <div class="info-grid">
                <x-info-item label="Tanggal">{{ Format::tanggal($purchase->purchase_date) }}</x-info-item>
                <x-info-item label="Supplier">{{ $purchase->supplier->name }}</x-info-item>
                <x-info-item label="Nomor nota supplier">{{ $purchase->supplier_invoice }}</x-info-item>
                <x-info-item label="Dicatat oleh">{{ $purchase->user->name }}</x-info-item>
                <x-info-item label="Dicatat pada">{{ Format::tanggalJam($purchase->created_at) }}</x-info-item>
                @if ($purchase->note)
                    <x-info-item label="Catatan" wide>{{ $purchase->note }}</x-info-item>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Barang ({{ $purchase->items->count() }})</div>
        <div class="table-responsive">
            <table class="table table-hover">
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
                            <td class="fw-semibold">{{ $line->item->name }}</td>
                            <td class="text-end">{{ Format::qty($line->quantity, $line->item->unit) }}</td>
                            <td class="text-end">{{ Format::rupiah($line->price) }}</td>
                            <td class="text-end">{{ Format::rupiah($line->subtotal) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            <div class="totals">
                <div class="totals-row is-total"><span>Total</span><span>{{ Format::rupiah($purchase->total) }}</span></div>
            </div>
        </div>
    </div>

    <p class="text-muted small mt-3 mb-0">
        <i class="bi bi-lock me-1"></i>Pembelian yang sudah tersimpan tidak bisa diubah. Master bisa menghapusnya selama stok barangnya belum terpakai.
    </p>
@endsection
