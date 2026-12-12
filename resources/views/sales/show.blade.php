@extends('layouts.app')

@section('title', $sale->code)

@section('content')
    <x-page-header :title="$sale->code" subtitle="Detail penjualan"
                   :breadcrumb="['Riwayat Penjualan' => route('sales.index'), $sale->code => null]">
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Kembali</a>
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
        <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-primary">
            <i class="bi bi-printer me-1"></i>Cetak Struk
        </a>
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
                        Total {{ Format::rupiah($sale->grand_total) }} dikembalikan ke pembeli.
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

    <div class="card mb-3">
        <div class="card-header">Informasi penjualan</div>
        <div class="card-body">
            <div class="info-grid">
                <x-info-item label="Tanggal">{{ Format::tanggalJam($sale->sale_date) }}</x-info-item>
                <x-info-item label="Kasir">{{ $sale->user->name }}</x-info-item>
                <x-info-item label="Metode bayar"><x-status-badge :status="$sale->payment_method" :label="$methods[$sale->payment_method] ?? null" /></x-info-item>
                @if ($sale->payment_method !== 'cash' && $sale->payment_reference)
                    {{-- Referensi QRIS/kartu tidak wajib, jadi hanya tampil kalau ada isinya --}}
                    <x-info-item label="No. referensi">{{ $sale->payment_reference }}</x-info-item>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Barang yang dibeli ({{ $sale->items->count() }})</div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th class="text-end">Jumlah</th>
                        <th class="text-end">Harga</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $line)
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
                <div class="totals-row"><span>Subtotal</span><span>{{ Format::rupiah($sale->subtotal) }}</span></div>
                <div class="totals-row"><span>Diskon</span><span>{{ Format::rupiah($sale->discount) }}</span></div>
                <div class="totals-row is-total"><span>Grand total</span><span>{{ Format::rupiah($sale->grand_total) }}</span></div>
                @if ($sale->payment_method === 'cash')
                    <div class="totals-row text-muted"><span>Uang diterima</span><span>{{ Format::rupiah($sale->paid_amount) }}</span></div>
                    <div class="totals-row text-muted"><span>Kembalian</span><span>{{ Format::rupiah($sale->change_amount) }}</span></div>
                @endif
            </div>
        </div>
    </div>
@endsection
