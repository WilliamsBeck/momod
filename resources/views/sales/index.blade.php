@extends('layouts.app')

@section('title', 'Riwayat Penjualan')

@section('content')
    <x-page-header title="Riwayat Penjualan" subtitle="Semua transaksi penjualan dari kasir">
        <a href="{{ route('pos.index') }}" class="btn btn-primary">
            <i class="bi bi-cart3 me-1"></i>Buka POS
        </a>
    </x-page-header>

    <x-filter-bar :action="route('sales.index')">
        <div class="col-sm-6 col-lg-3">
            <label for="q" class="form-label">Kode penjualan</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Contoh: PJ-2026" autofocus>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="date_from" class="form-label">Dari tanggal</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm @error('date_from') is-invalid @enderror">
            @error('date_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="date_to" class="form-label">Sampai tanggal</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm @error('date_to') is-invalid @enderror">
            @error('date_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="payment_method" class="form-label">Metode bayar</label>
            <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach ($methods as $value => $label)
                    <option value="{{ $value }}" @selected(request('payment_method') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </x-filter-bar>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th class="text-end">Jumlah barang</th>
                        <th class="text-end">Grand total</th>
                        <th>Metode bayar</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="text-nowrap fw-semibold">{{ $sale->code }}</td>
                            <td class="text-nowrap">{{ Format::tanggalJam($sale->sale_date) }}</td>
                            <td>{{ $sale->user->name }}</td>
                            <td class="text-end">{{ $sale->items_count }}</td>
                            <td class="text-end">{{ Format::rupiah($sale->grand_total) }}</td>
                            <td><x-status-badge :status="$sale->payment_method" /></td>
                            <td class="text-end">
                                <x-row-actions :show="route('sales.show', $sale)">
                                    <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-sm btn-outline-secondary btn-icon-sm"
                                       data-bs-toggle="tooltip" title="Cetak struk" aria-label="Cetak struk"><i class="bi bi-printer"></i></a>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="7"
                                       :message="request()->hasAny(['q', 'date_from', 'date_to', 'payment_method']) ? 'Penjualan tidak ditemukan.' : 'Belum ada penjualan.'" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$sales" />
    </div>
@endsection
