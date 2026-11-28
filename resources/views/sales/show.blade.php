@extends('layouts.app')

@section('title', $sale->code)

@section('content')
    <x-page-header :title="$sale->code" :subtitle="\Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') . ' · Kasir: ' . $sale->user->name">
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-primary">
            <i class="bi bi-printer me-1"></i>Cetak Struk
        </a>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Barang yang dibeli ({{ $sale->items->count() }})</div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->items as $line)
                                <tr>
                                    <td class="fw-semibold">{{ $line->item->name }}</td>
                                    <td class="text-end">{{ number_format($line->quantity, 2, ',', '.') }} {{ $line->item->unit }}</td>
                                    <td class="text-end">Rp {{ number_format($line->price, 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($line->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Pembayaran</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-6">Subtotal</dt>
                        <dd class="col-6 text-end">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</dd>

                        <dt class="col-6">Diskon</dt>
                        <dd class="col-6 text-end">Rp {{ number_format($sale->discount, 0, ',', '.') }}</dd>

                        <dt class="col-6">Grand total</dt>
                        <dd class="col-6 text-end fw-bold">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</dd>

                        <dt class="col-6">Metode bayar</dt>
                        <dd class="col-6 text-end">{{ $methods[$sale->payment_method] ?? $sale->payment_method }}</dd>

                        @if ($sale->payment_method === 'cash')
                            <dt class="col-6">Uang diterima</dt>
                            <dd class="col-6 text-end">Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</dd>

                            <dt class="col-6">Kembalian</dt>
                            <dd class="col-6 text-end mb-0">Rp {{ number_format($sale->change_amount, 0, ',', '.') }}</dd>
                        @else
                            <dt class="col-6">No. referensi</dt>
                            <dd class="col-6 text-end mb-0">{{ $sale->payment_reference ?? '-' }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
