@extends('layouts.app')

@section('title', $sale->code)

@section('content')
    <x-page-header :title="$sale->code" :subtitle="\Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') . ' · Kasir: ' . $sale->user->name">
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-primary">
            <i class="bi bi-printer me-1"></i>Cetak Struk
        </a>
        {{-- Refund khusus master. Terkunci kalau sudah ada stock opname sesudah penjualan ini (BR-19). --}}
        @if (auth()->user()->isMaster())
            @if (\App\Support\PeriodLock::isLocked($sale->sale_date))
                <x-locked-badge :text="'Terkunci (opname ' . \App\Support\PeriodLock::lockedUntil()->format('d/m/Y') . ')'" />
            @else
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#refund-modal">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Refund
                </button>
            @endif
        @endif
    </x-page-header>

    {{-- Modal refund: khusus master, dikonfirmasi dengan password master yang sedang login --}}
    @if (auth()->user()->isMaster())
    <div class="modal fade" id="refund-modal" tabindex="-1" aria-labelledby="refund-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('sales.refund', $sale) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="refund-modal-title">Refund {{ $sale->code }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Penjualan ini akan dihapus dan stok semua barangnya dikembalikan.
                        Total Rp {{ number_format($sale->grand_total, 0, ',', '.') }} dikembalikan ke pembeli.
                    </p>
                    <div class="mb-3">
                        <label for="refund-password" class="form-label">Masukkan password Anda untuk konfirmasi</label>
                        <input type="password" name="password" id="refund-password" class="form-control" required autocomplete="off">
                    </div>
                    <div>
                        <label for="refund-reason" class="form-label">Alasan <span class="text-muted">(opsional)</span></label>
                        <input type="text" name="reason" id="refund-reason" class="form-control" maxlength="255" placeholder="Contoh: barang salah ambil">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Refund</button>
                </div>
            </form>
        </div>
    </div>
    @endif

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
                        @elseif ($sale->payment_reference)
                            {{-- Referensi QRIS/kartu tidak wajib, jadi hanya tampil kalau ada isinya --}}
                            <dt class="col-6">No. referensi</dt>
                            <dd class="col-6 text-end mb-0">{{ $sale->payment_reference }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
